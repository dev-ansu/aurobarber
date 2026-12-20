<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SyncBrandIconsCommand extends Command
{
    protected $signature = 'aurobarber:sync-brand-icons';

    protected $description = 'Sincroniza ícones PWA (192/512/maskable), apple-touch-icon, pwa-icon.svg e favicon.ico diretamente a partir de public/brand/icon.svg';

    public function handle(): int
    {
        $sourceSvg = public_path((string) config('brand.assets.icon_svg', 'brand/icon.svg'));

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

        // Renderiza o ícone mestre em alta resolução (1024x1024) diretamente de public/brand/icon.svg
        $master = $this->renderIconSvgMaster($sourceSvg, 1024);
        if (! $master) {
            $this->error('Não foi possível rasterizar public/brand/icon.svg.');

            return self::FAILURE;
        }

        $srcW = imagesx($master);
        $srcH = imagesy($master);

        // 1. Ícones padrão transparentes (any)
        $this->saveResizedPng($master, $srcW, $srcH, 512, public_path('icons/icon-512.png'), false, 1.0);
        $this->saveResizedPng($master, $srcW, $srcH, 192, public_path('icons/icon-192.png'), false, 1.0);

        // 2. Ícones maskable Android (safe-zone de 20% sobre fundo escuro #020617)
        $this->saveResizedPng($master, $srcW, $srcH, 512, public_path('icons/icon-maskable-512.png'), true, 0.78);
        $this->saveResizedPng($master, $srcW, $srcH, 192, public_path('icons/icon-maskable-192.png'), true, 0.78);

        // 3. Apple Touch Icon 180x180 (iOS exige fundo opaco)
        $this->saveResizedPng($master, $srcW, $srcH, 180, public_path('apple-touch-icon.png'), true, 0.86);

        // 4. Favicon.png (32x32) e Favicon.ico (PNG 48x48 encapsulado em formato ICO moderno)
        $this->saveResizedPng($master, $srcW, $srcH, 32, public_path('favicon.png'), false, 1.0);

        $faviconTmp = storage_path('app/private/tmp/favicon-48.png');
        File::ensureDirectoryExists(dirname($faviconTmp));
        $this->saveResizedPng($master, $srcW, $srcH, 48, $faviconTmp, false, 1.0);
        $pngBytes = (string) File::get($faviconTmp);
        File::delete($faviconTmp);

        $icoHeader = pack('vvv', 0, 1, 1);
        $icoEntry = pack('CCCCvvVV', 48, 48, 0, 0, 1, 32, strlen($pngBytes), 22);
        File::put(public_path('favicon.ico'), $icoHeader.$icoEntry.$pngBytes);

        imagedestroy($master);

        $this->info('Ícones da marca sincronizados com sucesso diretamente a partir de public/brand/icon.svg!');

        return self::SUCCESS;
    }

    /**
     * Rasteriza public/brand/icon.svg em um canvas GD de alta resolução.
     * Usa Imagick quando disponível; caso contrário, usa renderização vetorial
     * supersampled (2x) fiel ao SVG oficial (squircle gradiente âmbar + 'A' geométrico).
     */
    private function renderIconSvgMaster(string $svgPath, int $targetSize): ?\GdImage
    {
        if (extension_loaded('imagick') && class_exists(\Imagick::class)) {
            try {
                $imagick = new \Imagick;
                $imagick->setBackgroundColor(new \ImagickPixel('transparent'));
                $imagick->setResolution(512, 512);
                $imagick->readImage($svgPath);
                $imagick->setImageFormat('png32');
                $imagick->resizeImage($targetSize, $targetSize, \Imagick::FILTER_LANCZOS, 1);
                $blob = $imagick->getImageBlob();
                $imagick->clear();
                $imagick->destroy();

                $img = @imagecreatefromstring($blob);
                if ($img instanceof \GdImage) {
                    return $img;
                }
            } catch (\Throwable) {
                // Fallback para o renderizador vetorial GD abaixo
            }
        }

        // Renderização vetorial fiel ao public/brand/icon.svg (viewBox 0 0 128 128)
        $canvas = imagecreatetruecolor($targetSize, $targetSize);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $targetSize, $targetSize, $transparent);

        $scale = $targetSize / 128.0;

        // Parâmetros exatos do squircle em public/brand/icon.svg:
        // <rect x="6" y="6" width="116" height="116" rx="28" />
        $minCoord = 6.0 * $scale;
        $maxCoord = 122.0 * $scale;
        $radius = 28.0 * $scale;
        $innerMin = $minCoord + $radius;
        $innerMax = $maxCoord - $radius;

        // Gradiente linear exato: (12, 8) -> (116, 120)
        // 0%: #FACC15 (250, 204, 21), 52%: #F59E0B (245, 158, 11), 100%: #EA580C (234, 88, 12)
        $gx1 = 12.0 * $scale;
        $gy1 = 8.0 * $scale;
        $gdx = (116.0 - 12.0) * $scale;
        $gdy = (120.0 - 8.0) * $scale;
        $gLenSq = ($gdx * $gdx) + ($gdy * $gdy);

        $colorCache = [];
        for ($y = (int) floor($minCoord); $y <= (int) ceil($maxCoord); $y++) {
            for ($x = (int) floor($minCoord); $x <= (int) ceil($maxCoord); $x++) {
                // Distância suave à borda arredondada (anti-aliasing de 1px)
                $dx = 0.0;
                if ($x < $innerMin) {
                    $dx = $innerMin - $x;
                } elseif ($x > $innerMax) {
                    $dx = $x - $innerMax;
                }

                $dy = 0.0;
                if ($y < $innerMin) {
                    $dy = $innerMin - $y;
                } elseif ($y > $innerMax) {
                    $dy = $y - $innerMax;
                }

                $alpha = 0;
                if ($dx > 0.0 || $dy > 0.0) {
                    $dist = sqrt(($dx * $dx) + ($dy * $dy));
                    if ($dist > $radius + 0.75) {
                        continue;
                    }
                    if ($dist > $radius - 0.75) {
                        $coverage = ($radius + 0.75 - $dist) / 1.5;
                        $alpha = (int) round(127 * (1.0 - max(0.0, min(1.0, $coverage))));
                    }
                }

                $t = ((($x - $gx1) * $gdx) + (($y - $gy1) * $gdy)) / $gLenSq;
                $t = max(0.0, min(1.0, $t));

                if ($t <= 0.52) {
                    $lt = $t / 0.52;
                    $r = (int) round(250 + (245 - 250) * $lt);
                    $g = (int) round(204 + (158 - 204) * $lt);
                    $b = (int) round(21 + (11 - 21) * $lt);
                } else {
                    $lt = ($t - 0.52) / 0.48;
                    $r = (int) round(245 + (234 - 245) * $lt);
                    $g = (int) round(158 + (88 - 158) * $lt);
                    $b = (int) round(11 + (12 - 11) * $lt);
                }

                $key = ($r << 24) | ($g << 16) | ($b << 8) | $alpha;
                if (! isset($colorCache[$key])) {
                    $colorCache[$key] = imagecolorallocatealpha($canvas, $r, $g, $b, $alpha);
                }

                imagesetpixel($canvas, $x, $y, $colorCache[$key]);
            }
        }

        // Desenha os dois polígonos do 'A' geométrico (#070B19)
        imagealphablending($canvas, true);
        if (function_exists('imageantialias')) {
            @imageantialias($canvas, true);
        }
        $dark = imagecolorallocate($canvas, 7, 11, 25);

        $path1 = [
            64.0 * $scale, 26.0 * $scale,
            30.0 * $scale, 98.0 * $scale,
            48.5 * $scale, 98.0 * $scale,
            78.5 * $scale, 72.5 * $scale,
            56.0 * $scale, 80.5 * $scale,
            64.0 * $scale, 58.0 * $scale,
            71.2 * $scale, 71.8 * $scale,
            86.8 * $scale, 66.8 * $scale,
        ];

        $path2 = [
            89.2 * $scale, 71.2 * $scale,
            74.5 * $scale, 78.6 * $scale,
            81.5 * $scale, 98.0 * $scale,
            98.0 * $scale, 98.0 * $scale,
        ];

        imagefilledpolygon($canvas, $path1, $dark);
        imagefilledpolygon($canvas, $path2, $dark);

        return $canvas;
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
