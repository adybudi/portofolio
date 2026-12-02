<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certification;
use App\Models\Experience;
use App\Models\Portfolio;
use App\Models\Product;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Tool;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BackupController extends Controller
{
    /**
     * Export all CMS data as downloadable JSON stream.
     */
    public function exportBackup(Request $request)
    {
        Gate::authorize('manage-backup');

        $backupData = [
            'exported_at' => now()->toIso8601String(),
            'app' => 'Portofolio & Tools Hub',
            'portfolios' => Portfolio::all(),
            'products' => Product::all(),
            'services' => Service::all(),
            'tools' => Tool::all(),
            'experiences' => Experience::all(),
            'certifications' => Certification::all(),
            'settings' => Setting::all(),
        ];

        $randomSuffix = Str::random(8);
        $filename = 'backup_portofolio_cms_' . date('Y_m_d_His') . '_' . $randomSuffix . '.json';

        AuditLogger::logBackupActivity('export', 'success', ['filename' => $filename]);

        return response()->streamDownload(function () use ($backupData) {
            echo json_encode($backupData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, $filename, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Preview and validate uploaded backup file before destructive import.
     */
    public function previewImport(Request $request)
    {
        Gate::authorize('manage-backup');

        $request->validate([
            'backup_file' => 'required|file|mimes:json,txt|max:5120',
        ], [
            'backup_file.max' => 'Ukuran file backup tidak boleh melebihi 5MB.',
            'backup_file.mimes' => 'Format file backup harus berupa JSON.',
        ]);

        $file = $request->file('backup_file');
        $rawContent = file_get_contents($file->getRealPath());

        $content = json_decode($rawContent, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($content)) {
            AuditLogger::logBackupActivity('import_preview', 'failed', ['reason' => 'invalid_json']);
            return back()->withErrors(['backup_file' => 'File JSON backup tidak valid atau rusak.']);
        }

        // Validate structure
        $validKeys = ['portfolios', 'products', 'services', 'tools', 'experiences', 'certifications', 'settings'];
        $hasKey = false;
        foreach ($validKeys as $key) {
            if (isset($content[$key]) && is_array($content[$key])) {
                $hasKey = true;
                break;
            }
        }

        if (!$hasKey) {
            AuditLogger::logBackupActivity('import_preview', 'failed', ['reason' => 'invalid_structure']);
            return back()->withErrors(['backup_file' => 'Struktur file backup tidak sesuai spesifikasi sistem.']);
        }

        // Path Traversal Security Verification
        try {
            $this->validatePathTraversalSafety($content);
        } catch (\InvalidArgumentException $e) {
            AuditLogger::logBackupActivity('import_preview', 'failed', ['reason' => 'path_traversal_attempt', 'message' => $e->getMessage()]);
            return back()->withErrors(['backup_file' => 'File backup ditolak karena berisi path berbahaya (path traversal).']);
        }

        $summary = [
            'portfolios'     => count($content['portfolios'] ?? []),
            'products'       => count($content['products'] ?? []),
            'services'       => count($content['services'] ?? []),
            'tools'          => count($content['tools'] ?? []),
            'experiences'    => count($content['experiences'] ?? []),
            'certifications' => count($content['certifications'] ?? []),
            'settings'       => count($content['settings'] ?? []),
        ];

        session([
            'pending_backup_import' => $content,
            'pending_backup_token' => Str::random(32),
        ]);

        return view('admin.backup.confirm', compact('summary'));
    }

    /**
     * Perform destructive import inside DB transaction with password re-authentication.
     */
    public function importBackup(Request $request)
    {
        Gate::authorize('manage-backup');

        $request->validate([
            'password' => 'required|string',
            'token' => 'required|string',
        ], [
            'password.required' => 'Password konfirmasi wajib diisi untuk melakukan import.',
            'token.required' => 'Token konfirmasi import tidak ditemukan. Silakan upload ulang file backup.',
        ]);

        if (!Hash::check($request->password, auth()->user()->password)) {
            AuditLogger::logBackupActivity('import_auth', 'failed', ['reason' => 'invalid_password']);
            return back()->withErrors(['password' => 'Password konfirmasi salah. Prosedur import dibatalkan.']);
        }

        $sessionToken = (string) session('pending_backup_token');

        if ($sessionToken === '' || ! hash_equals($sessionToken, (string) $request->input('token'))) {
            session()->forget(['pending_backup_import', 'pending_backup_token']);
            AuditLogger::logBackupActivity('import_execute', 'failed', ['reason' => 'invalid_confirmation_token']);

            return redirect()->route('admin.settings.index')->withErrors([
                'backup_file' => 'Token konfirmasi import tidak valid atau sesi telah kedaluwarsa. Silakan upload ulang file backup.',
            ]);
        }

        $content = session('pending_backup_import');
        if (!$content || !is_array($content)) {
            return redirect()->route('admin.settings.index')->withErrors(['backup_file' => 'Sesi import telah kedaluwarsa. Silakan upload ulang file backup.']);
        }

        try {
            DB::transaction(function () use ($content) {
                $allowedSettingKeys = [
                    'site_name', 'hero_title', 'hero_subtitle', 'about_text',
                    'github_url', 'linkedin_url', 'email', 'spline_embed_url',
                    'seo_keywords', 'seo_meta_desc', 'seo_site_title_template', 'seo_robots_indexing',
                    'seo_google_site_verification', 'seo_ga4_id', 'seo_og_image_path', 'seo_author_name',
                    'seo_twitter_handle', 'seo_enable_schema_jsonld', 'stat_years_experience',
                    'stat_projects_completed', 'stat_satisfied_clients', 'editorial_quote',
                    'show_portfolio_section', 'show_products_section', 'show_services_section',
                    'show_experience_section', 'show_certifications_section',
                    'show_contact_section',
                    // Media & maintenance copy are content too; keep them in sync.
                    'cv_file_path', 'hero_avatar', 'hero_avatars', 'hero_hover_duration',
                    'maintenance_title', 'maintenance_message', 'maintenance_until',
                ];

                if (isset($content['settings']) && is_array($content['settings'])) {
                    foreach ($content['settings'] as $s) {
                        if (!isset($s['key']) || !in_array($s['key'], $allowedSettingKeys, true)) {
                            continue;
                        }

                        // Never blank out a live setting when the backup carries null.
                        if (!array_key_exists('value', $s) || $s['value'] === null) {
                            continue;
                        }

                        $settingKey = $s['key'];
                        $settingValue = (string) $s['value'];

                        if (in_array($settingKey, ['cv_file_path', 'hero_avatar'], true)) {
                            $settingValue = $this->sanitizeFilePath($settingValue) ?? '';
                        } elseif ($settingKey === 'hero_avatars') {
                            $decoded = json_decode($settingValue, true);
                            if (!is_array($decoded)) {
                                continue;
                            }

                            $paths = [];
                            foreach ($decoded as $path) {
                                if (!is_string($path)) {
                                    continue;
                                }
                                $safePath = $this->sanitizeFilePath($path);
                                if ($safePath !== null) {
                                    $paths[] = $safePath;
                                }
                            }

                            if (empty($paths)) {
                                continue;
                            }

                            $settingValue = json_encode(array_values(array_unique($paths)));
                        } elseif ($settingKey === 'seo_og_image_path') {
                            $settingValue = $this->sanitizeFilePath($settingValue) ?? '';
                        } elseif ($settingKey === 'seo_robots_indexing') {
                            if (!in_array($settingValue, ['index, follow', 'noindex, follow', 'noindex, nofollow'], true)) {
                                continue;
                            }
                        } elseif ($settingKey === 'seo_ga4_id') {
                            if ($settingValue !== '' && !preg_match('/^G-[A-Z0-9]{4,20}$/', $settingValue)) {
                                continue;
                            }
                        } elseif ($settingKey === 'seo_google_site_verification') {
                            if ($settingValue !== '' && !preg_match('/^[A-Za-z0-9_\-]+$/', $settingValue)) {
                                continue;
                            }
                        } elseif ($settingKey === 'seo_twitter_handle') {
                            if ($settingValue !== '' && !preg_match('/^@?[A-Za-z0-9_]{1,15}$/', $settingValue)) {
                                continue;
                            }
                        } elseif ($settingKey === 'seo_enable_schema_jsonld') {
                            $settingValue = $settingValue === '1' ? '1' : '0';
                        } elseif ($settingKey === 'hero_hover_duration') {
                            $settingValue = (string) max(200, min(10000, (int) $settingValue));
                        } elseif (in_array($settingKey, ['github_url', 'linkedin_url'], true)) {
                            $settingValue = $this->sanitizeHttpUrl($settingValue) ?? '';
                        } elseif ($settingKey === 'spline_embed_url') {
                            $settingValue = $this->sanitizeSplineUrl($settingValue) ?? '';
                        }

                        Setting::set($settingKey, $settingValue);
                    }
                }

                if (isset($content['portfolios']) && is_array($content['portfolios'])) {
                    foreach ($content['portfolios'] as $p) {
                        if (isset($p['title'])) {
                            // Prefer the stored slug; fall back to a deterministic slug so
                            // repeated imports update existing rows instead of duplicating them.
                            $identity = !empty($p['slug']) ? ['slug' => $p['slug']] : ['title' => $p['title']];
                            $slug = !empty($p['slug']) ? $p['slug'] : Str::slug($p['title']);

                            Portfolio::updateOrCreate($identity, [
                                'slug' => $slug,
                                'title' => $p['title'],
                                'description' => $p['description'] ?? '',
                                'image_path' => $this->sanitizeFilePath($p['image_path'] ?? null),
                                'project_url' => $this->sanitizeHttpUrl($p['project_url'] ?? null),
                                'category' => $p['category'] ?? 'Web App',
                                'tech_stack' => $p['tech_stack'] ?? null,
                                'meta_title' => $p['meta_title'] ?? null,
                                'meta_description' => $p['meta_description'] ?? null,
                                'og_image' => $this->sanitizeFilePath($p['og_image'] ?? null),
                                'canonical_url' => $this->sanitizeHttpUrl($p['canonical_url'] ?? null),
                                'is_featured' => $p['is_featured'] ?? false,
                            ]);
                        }
                    }
                }

                if (isset($content['products']) && is_array($content['products'])) {
                    foreach ($content['products'] as $prod) {
                        $title = $prod['title'] ?? null;

                        // A product without slug and title cannot be matched safely.
                        if (empty($prod['slug']) && empty($title)) {
                            continue;
                        }

                        $identity = !empty($prod['slug']) ? ['slug' => $prod['slug']] : ['title' => $title];
                        $slug = !empty($prod['slug']) ? $prod['slug'] : Str::slug($title);

                        Product::updateOrCreate($identity, [
                            'slug' => $slug,
                            'title' => $title,
                            'description' => $prod['description'] ?? null,
                            'price' => $prod['price'] ?? null,
                            'category' => $prod['category'] ?? null,
                            'link' => $this->sanitizeHttpUrl($prod['link'] ?? null),
                            'image_path' => $this->sanitizeFilePath($prod['image_path'] ?? null),
                            'meta_title' => $prod['meta_title'] ?? null,
                            'meta_description' => $prod['meta_description'] ?? null,
                            'og_image' => $this->sanitizeFilePath($prod['og_image'] ?? null),
                            'canonical_url' => $this->sanitizeHttpUrl($prod['canonical_url'] ?? null),
                            'is_active' => $prod['is_active'] ?? true,
                            'order' => $prod['order'] ?? 0,
                        ]);
                    }
                }

                if (isset($content['services']) && is_array($content['services'])) {
                    foreach ($content['services'] as $srv) {
                        if (isset($srv['title'])) {
                            $identity = !empty($srv['slug']) ? ['slug' => $srv['slug']] : ['title' => $srv['title']];
                            $slug = !empty($srv['slug']) ? $srv['slug'] : Str::slug($srv['title']);

                            Service::updateOrCreate($identity, [
                                'slug' => $slug,
                                'title' => $srv['title'],
                                'description' => $srv['description'] ?? null,
                                'price' => $srv['price'] ?? null,
                                'has_discount' => $srv['has_discount'] ?? false,
                                'discount_price' => $srv['discount_price'] ?? null,
                                'image' => $this->sanitizeFilePath($srv['image'] ?? null),
                                'meta_title' => $srv['meta_title'] ?? null,
                                'meta_description' => $srv['meta_description'] ?? null,
                                'og_image' => $this->sanitizeFilePath($srv['og_image'] ?? null),
                                'canonical_url' => $this->sanitizeHttpUrl($srv['canonical_url'] ?? null),
                                'features' => $srv['features'] ?? null,
                                'is_active' => $srv['is_active'] ?? true,
                                'order' => $srv['order'] ?? 0,
                            ]);
                        }
                    }
                }

                if (isset($content['tools']) && is_array($content['tools'])) {
                    foreach ($content['tools'] as $t) {
                        $safeToolUrl = $this->sanitizeHttpUrl($t['url'] ?? null);

                        if (isset($t['name']) && $safeToolUrl !== null) {
                            $identity = !empty($t['slug']) ? ['slug' => $t['slug']] : ['name' => $t['name']];
                            $slug = !empty($t['slug']) ? $t['slug'] : Str::slug($t['name']);

                            Tool::updateOrCreate($identity, [
                                'slug' => $slug,
                                'name' => $t['name'],
                                'description' => $t['description'] ?? '',
                                'icon_path' => $this->sanitizeFilePath($t['icon_path'] ?? null),
                                'url' => $safeToolUrl,
                                'category' => $t['category'] ?? 'Developer Utility',
                                'is_active' => $t['is_active'] ?? true,
                                'clicks_count' => $t['clicks_count'] ?? 0,
                            ]);
                        }
                    }
                }

                if (isset($content['experiences']) && is_array($content['experiences'])) {
                    foreach ($content['experiences'] as $exp) {
                        if (isset($exp['title']) && isset($exp['company'])) {
                            Experience::updateOrCreate([
                                'title' => $exp['title'],
                                'company' => $exp['company'],
                            ], [
                                'period' => $exp['period'] ?? '',
                                'description' => $exp['description'] ?? null,
                                'order' => $exp['order'] ?? 0,
                            ]);
                        }
                    }
                }

                if (isset($content['certifications']) && is_array($content['certifications'])) {
                    foreach ($content['certifications'] as $c) {
                        if (isset($c['name'])) {
                            Certification::updateOrCreate(['name' => $c['name']], [
                                'issuer' => $c['issuer'] ?? '',
                                'issue_date' => $c['issue_date'] ?? null,
                                'credential_url' => $this->sanitizeHttpUrl($c['credential_url'] ?? null),
                                'order' => $c['order'] ?? 0,
                            ]);
                        }
                    }
                }
            });

            session()->forget(['pending_backup_import', 'pending_backup_token']);
            AuditLogger::logBackupActivity('import_execute', 'success', ['status' => 'imported']);

            return redirect()->route('admin.settings.index')->with('success', 'Data backup berhasil di-import dan disinkronisasi ke sistem.');
        } catch (\Throwable $e) {
            session()->forget(['pending_backup_import', 'pending_backup_token']);
            AuditLogger::logBackupActivity('import_execute', 'failed', ['reason' => $e->getMessage()]);

            return redirect()->route('admin.settings.index')->withErrors(['backup_file' => 'Import gagal dilakukan dan database telah di-rollback: ' . $e->getMessage()]);
        }
    }

    /**
     * Inspect all path properties in JSON payload to prevent path traversal.
     */
    private function validatePathTraversalSafety(array $data): bool
    {
        $this->scanPayloadForTraversal($data);

        return true;
    }

    private function scanPayloadForTraversal(mixed $node): void
    {
        if (!is_array($node)) {
            return;
        }

        // Settings use an indirection: ['key' => 'hero_avatar', 'value' => '...'].
        if (isset($node['key'], $node['value']) && is_string($node['key'])) {
            $settingKey = strtolower($node['key']);

            if ($this->isSensitivePathKey($settingKey)) {
                if ($settingKey === 'hero_avatars' && is_string($node['value'])) {
                    $decoded = json_decode($node['value'], true);

                    if (is_array($decoded)) {
                        foreach ($decoded as $path) {
                            if (is_string($path)) {
                                $this->assertSafePath($path, $settingKey);
                            }
                        }
                    }
                } elseif (is_string($node['value'])) {
                    $this->assertSafePath($node['value'], $settingKey);
                }
            }
        }

        foreach ($node as $key => $value) {
            if (is_string($key) && is_string($value) && $this->isSensitivePathKey($key)) {
                $this->assertSafePath($value, $key);
            }

            if (is_array($value)) {
                $this->scanPayloadForTraversal($value);
            }
        }
    }

    private function isSensitivePathKey(string $key): bool
    {
        $key = strtolower($key);

        foreach (['path', 'file', 'image', 'avatar', 'icon'] as $fragment) {
            if (str_contains($key, $fragment)) {
                return true;
            }
        }

        return false;
    }

    private function assertSafePath(string $value, string $key): void
    {
        if ($this->hasTraversalAttempt($value)) {
            throw new \InvalidArgumentException("Path traversal attempt detected in key [{$key}]: {$value}");
        }
    }

    private function hasTraversalAttempt(string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        if (str_contains($path, '..') || str_contains($path, "\\") || Str::startsWith($path, '/')) {
            return true;
        }

        $forbiddenKeywords = ['.env', 'config/', 'storage/', 'vendor/', 'app/', 'routes/', 'bootstrap/', 'database/'];
        foreach ($forbiddenKeywords as $keyword) {
            if (str_contains(strtolower($path), $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function sanitizeHttpUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $url = trim($url);
        $parts = parse_url($url);

        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return null;
        }

        return $url;
    }

    private function sanitizeSplineUrl(?string $url): ?string
    {
        $clean = $this->sanitizeHttpUrl($url);

        if ($clean === null) {
            return null;
        }

        $host = strtolower((string) parse_url($clean, PHP_URL_HOST));

        if ($host !== 'spline.design' && !str_ends_with($host, '.spline.design')) {
            return null;
        }

        return $clean;
    }

    private function sanitizeFilePath(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        if ($this->hasTraversalAttempt($path)) {
            throw new \InvalidArgumentException("Invalid media path: {$path}");
        }

        return $path;
    }
}
