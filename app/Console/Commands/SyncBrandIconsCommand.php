<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SyncBrandIconsCommand extends Command
{
    protected $signature = 'aurobarber:sync-brand-icons';

    protected $description = 'Sincroniza ícones PWA (192/512/maskable), apple-touch-icon, pwa-icon.svg e favicon.ico a partir de public/brand/';

    public function handle(): int
    {
        $sourceSvg = public_path((string) config('brand.assets.icon_svg', 'brand/icon.svg'));
        $sourcePng = public_path((string) config('brand.assets.og_image', 'brand/google-brand-logo.png'));

        if (! File::exists($sourceSvg)) {
            $this->error("Arquivo SVG de origem não encontrado: {$sourceSvg}");

            return self::FAILURE;
        }

        File::ensureDirectoryExists(public_path('icons'));
        File::copy($sourceSvg, public_path('pwa-icon.svg'));
        File::copy($sourceSvg, public_path('icons/icon.svg'));
        File::copy($sourceSvg, public_path('favicon.svg'));

        if (! extension_loaded('gd')) {
            $this->warn('Extensão PHP GD indisponível; apenas SVGs foram sincronizados.');

            return self::SUCCESS;
        }

        if (! File::exists($sourcePng)) {
            $this->warn("Arquivo PNG 512x512 de origem não encontrado: {$sourcePng}");

            return self::SUCCESS;
        }

        $src = @imagecreatefrompng($sourcePng);
        if (! $src) {
            $this->error('Não foi possível abrir o PNG de origem para gerar ícones.');

            return self::FAILURE;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);

        // 1. Ícones padrão transparentes (any)
        $this->saveResizedPng($src, $srcW, $srcH, 512, public_path('icons/icon-512.png'), false);
        $this->saveResizedPng($src, $srcW, $srcH, 192, public_path('icons/icon-192.png'), false);

        // 2. Ícones maskable Android (com safe-zone de 10% sobre fundo escuro #020617)
        $this->saveResizedPng($src, $srcW, $srcH, 512, public_path('icons/icon-maskable-512.png'), true, 0.80);
        $this->saveResizedPng($src, $srcW, $srcH, 192, public_path('icons/icon-maskable-192.png'), true, 0.80);

        // 3. Apple Touch Icon 180x180 (iOS exige fundo opaco)
        $this->saveResizedPng($src, $srcW, $srcH, 180, public_path('apple-touch-icon.png'), true, 0.86);

        // 4. Favicon.png (32x32) e Favicon.ico (PNG 48x48 encapsulado em formato ICO moderno)
        $this->saveResizedPng($src, $srcW, $srcH, 32, public_path('favicon.png'), false);
        $faviconTmp = storage_path('app/private/tmp/favicon-48.png');
        File::ensureDirectoryExists(dirname($faviconTmp));
        $this->saveResizedPng($src, $srcW, $srcH, 48, $faviconTmp, false);
        $pngBytes = (string) File::get($faviconTmp);
        File::delete($faviconTmp);

        $icoHeader = pack('vvv', 0, 1, 1);
        $icoEntry = pack('CCCCvvVV', 48, 48, 0, 0, 1, 32, strlen($pngBytes), 22);
        File::put(public_path('favicon.ico'), $icoHeader.$icoEntry.$pngBytes);

        imagedestroy($src);

        $this->info('Ícones da marca sincronizados com sucesso a partir de public/brand/!');

        return self::SUCCESS;
    }

    private function saveResizedPng(
        \GdImage $src,
        int $srcW,
        int $srcH,
        int $size,
        string $destination,
        bool $opaqueDarkBackground,
        float $innerScale = 1.0
    ): void {
        $canvas = imagecreatetruecolor($size, $size);

        if ($opaqueDarkBackground) {
            imagealphablending($canvas, true);
            $bg = imagecolorallocate($canvas, 2, 6, 23); // #020617
            imagefilledrectangle($canvas, 0, 0, $size, $size, $bg);
        } else {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $size, $size, $transparent);
            imagealphablending($canvas, true);
        }

        $targetSize = (int) round($size * $innerScale);
        $offset = (int) floor(($size - $targetSize) / 2);

        imagecopyresampled($canvas, $src, $offset, $offset, 0, 0, $targetSize, $targetSize, $srcW, $srcH);
        imagesavealpha($canvas, ! $opaqueDarkBackground);
        imagepng($canvas, $destination, 6);
        imagedestroy($canvas);
    }
}
