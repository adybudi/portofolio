<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Support\DocxLayoutFixer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

class DocxPreviewController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'document' => ['required', 'file', 'max:25600'],
            'repair_headings' => ['sometimes', 'array', 'max:20'],
            'repair_headings.*' => ['string', 'max:180'],
        ]);

        $file = $request->file('document');

        if (! $file || strtolower($file->getClientOriginalExtension()) !== 'docx') {
            return response()->json(['message' => 'File harus berformat DOCX.'], 422);
        }

        if (! $this->isDocx($file->getRealPath())) {
            return response()->json(['message' => 'Struktur DOCX tidak valid.'], 422);
        }

        try {
            $pdf = $this->convert($file, $request->input('repair_headings', []));
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Konverter DOCX belum siap. Hubungi admin atau coba lagi nanti.',
            ], 503);
        }

        if (! str_starts_with($pdf, '%PDF-')) {
            return response()->json(['message' => 'Konverter mengembalikan preview tidak valid.'], 502);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="docx-preview.pdf"',
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }

    public function repair(Request $request)
    {
        $request->validate([
            'document' => ['required', 'file', 'max:25600'],
            'repair_headings' => ['sometimes', 'array', 'max:20'],
            'repair_headings.*' => ['string', 'max:180'],
        ]);

        $file = $request->file('document');

        if (! $file || strtolower($file->getClientOriginalExtension()) !== 'docx' || ! $this->isDocx($file->getRealPath())) {
            return response()->json(['message' => 'Struktur DOCX tidak valid.'], 422);
        }

        $directory = storage_path('app/private/docx-preview/'.Str::uuid());
        $source = $directory.'/source.docx';
        $fixed = $directory.'/repaired.docx';

        File::ensureDirectoryExists($directory, 0755, true);

        try {
            if (! File::copy($file->getRealPath(), $source)) {
                throw new RuntimeException('Unable to stage DOCX.');
            }

            (new DocxLayoutFixer())->repair($source, $fixed, $request->input('repair_headings', []));

            return response()->streamDownload(function () use ($fixed, $directory): void {
                readfile($fixed);
                File::deleteDirectory($directory);
            }, $file->getClientOriginalName(), [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ]);
        } catch (Throwable $exception) {
            File::deleteDirectory($directory);
            report($exception);

            return response()->json(['message' => 'Gagal merapikan DOCX.'], 503);
        }
    }

    private function isDocx(string $path): bool
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            return false;
        }

        $valid = $zip->locateName('word/document.xml') !== false
            && $zip->locateName('word/_rels/document.xml.rels') !== false
            && $zip->locateName('[Content_Types].xml') !== false;

        $zip->close();

        return $valid;
    }

    private function convert($file, array $repairHeadings = []): string
    {
        $directory = storage_path('app/private/docx-preview/'.Str::uuid());
        $source = $directory.'/source.docx';
        $fixed = $directory.'/fixed.docx';

        File::ensureDirectoryExists($directory, 0755, true);

        try {
            if (! File::copy($file->getRealPath(), $source)) {
                throw new RuntimeException('Unable to stage DOCX.');
            }

            (new DocxLayoutFixer())->repair($source, $fixed, $repairHeadings);

            $url = config('tools.docx_converter_url');

            if (is_string($url) && $url !== '') {
                $response = Http::timeout(120)
                    ->accept('application/pdf')
                    ->attach('files', File::get($fixed), $file->getClientOriginalName())
                    ->post($url);

                if (! $response->successful()) {
                    throw new RuntimeException('Converter returned HTTP '.$response->status());
                }

                return $response->body();
            }

            return $this->convertLocally($fixed, $directory);
        } finally {
            File::deleteDirectory($directory);
        }
    }

    private function resolveBinary(): string
    {
        $configured = (string) config('tools.docx_converter_binary', 'soffice');

        if (is_file($configured) && is_executable($configured)) {
            return $configured;
        }

        foreach ([
            '/opt/homebrew/bin/soffice',
            '/usr/local/bin/soffice',
            '/Applications/LibreOffice.app/Contents/MacOS/soffice',
            '/usr/bin/soffice',
            '/usr/lib/libreoffice/program/soffice',
        ] as $candidate) {
            if (is_file($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException('LibreOffice soffice binary not found.');
    }

    private function convertLocally(string $input, string $directory): string
    {
        $profile = $directory.'/profile';
        $output = $directory.'/'.pathinfo($input, PATHINFO_FILENAME).'.pdf';

        File::ensureDirectoryExists($profile, 0755, true);

        $process = new Process([
            $this->resolveBinary(),
            '--headless',
            '--norestore',
            '-env:UserInstallation=file://'.$profile,
            '--convert-to',
            'pdf:writer_pdf_Export',
            '--outdir',
            $directory,
            $input,
        ]);

        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful() || ! File::exists($output)) {
            throw new RuntimeException('DOCX conversion failed ('.$process->getExitCode().'): '.$process->getErrorOutput().' '.$process->getOutput());
        }

        return File::get($output);
    }

}
