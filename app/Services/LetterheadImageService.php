<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LetterheadImageService
{
    public const MAX_SIZE_KB = 2048;

    /**
     * Validate, sanitize (for SVG), inspect dimensions, and store a custom header/footer image.
     *
     * @return array{path: string, warnings: array<int, string>, width: ?int, height: ?int}
     */
    public function processUpload(UploadedFile $file, string $type): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        $mime = strtolower((string) $file->getMimeType());

        $isSvg = $ext === 'svg' || str_contains($mime, 'svg');
        $isRaster = in_array($ext, ['png', 'jpg', 'jpeg'], true)
            && in_array($mime, ['image/png', 'image/jpeg', 'image/jpg'], true);

        if (!$isSvg && !$isRaster) {
            throw ValidationException::withMessages([
                "report_custom_{$type}_image" => 'Only PNG, JPG, JPEG, and sanitized SVG files are supported.',
            ]);
        }

        $warnings = [];
        $width = null;
        $height = null;

        if ($isSvg) {
            $rawContent = file_get_contents($file->getRealPath());
            if ($rawContent === false || trim($rawContent) === '') {
                throw ValidationException::withMessages([
                    "report_custom_{$type}_image" => 'Uploaded SVG file is empty or unreadable.',
                ]);
            }

            $sanitized = $this->sanitizeSvg($rawContent, $type);
            $filename = 'uploads/letterhead/' . $type . '_' . Str::uuid() . '.svg';
            Storage::disk('public')->put($filename, $sanitized);
        } else {
            $imgInfo = @getimagesize($file->getRealPath());
            if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
                throw ValidationException::withMessages([
                    "report_custom_{$type}_image" => 'Uploaded image file is corrupted or unreadable.',
                ]);
            }

            $width = (int) $imgInfo[0];
            $height = (int) $imgInfo[1];
            $warnings = $this->evaluateDimensions($width, $height, $type);

            $safeExt = $ext === 'jpeg' ? 'jpg' : $ext;
            $filename = $file->storeAs(
                'uploads/letterhead',
                $type . '_' . Str::uuid() . '.' . $safeExt,
                'public'
            );
        }

        return [
            'path' => $filename,
            'warnings' => $warnings,
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * Strictly sanitize SVG XML, rejecting scripts, external resources, and unsafe elements.
     */
    public function sanitizeSvg(string $rawSvg, string $type = 'header'): string
    {
        if (preg_match('/<!ENTITY|<!DOCTYPE/i', $rawSvg)) {
            throw ValidationException::withMessages([
                "report_custom_{$type}_image" => 'SVG contains disallowed DOCTYPE or ENTITY declarations.',
            ]);
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadXML($rawSvg, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (!$loaded || !$dom->documentElement || strtolower($dom->documentElement->nodeName) !== 'svg') {
            throw ValidationException::withMessages([
                "report_custom_{$type}_image" => 'Invalid SVG file structure.',
            ]);
        }

        $forbiddenTags = ['script', 'foreignobject', 'iframe', 'object', 'embed', 'applet', 'meta', 'link'];
        $xpath = new \DOMXPath($dom);

        foreach ($forbiddenTags as $tag) {
            $nodes = $dom->getElementsByTagName($tag);
            while ($nodes->length > 0) {
                $node = $nodes->item(0);
                if ($node && $node->parentNode) {
                    $node->parentNode->removeChild($node);
                }
            }
        }

        foreach ($xpath->query('//*') as $el) {
            if (!$el instanceof \DOMElement || !$el->hasAttributes()) {
                continue;
            }
            $toRemove = [];
            foreach ($el->attributes as $attr) {
                $name = strtolower($attr->nodeName);
                $val = trim($attr->nodeValue);

                if (str_starts_with($name, 'on')) {
                    $toRemove[] = $attr->nodeName;
                    continue;
                }

                if (in_array($name, ['href', 'xlink:href', 'src'], true)) {
                    if (
                        preg_match('/^(javascript|vbscript):/i', $val)
                        || preg_match('/^(https?:)?\/\//i', $val)
                        || (str_starts_with(strtolower($val), 'data:') && !preg_match('/^data:image\/(png|jpeg|jpg);base64,/i', $val))
                    ) {
                        $toRemove[] = $attr->nodeName;
                    }
                }
            }
            foreach ($toRemove as $attrName) {
                $el->removeAttribute($attrName);
            }
        }

        $output = $dom->saveXML($dom->documentElement);
        if ($output === false) {
            throw ValidationException::withMessages([
                "report_custom_{$type}_image" => 'Unable to process SVG content safely.',
            ]);
        }

        return $output;
    }

    /**
     * Evaluate raster dimensions against recommended 300 DPI print targets without blocking upload.
     */
    protected function evaluateDimensions(int $width, int $height, string $type): array
    {
        $warnings = [];
        $targetRatio = $type === 'footer' ? 9.5 : 4.75;
        $recommendedDims = $type === 'footer' ? '2244 × 236 px (9.5:1)' : '2244 × 472 px (4.75:1)';

        if ($width < 1000) {
            $warnings[] = "Image width ({$width}px) is below recommended 300 DPI print resolution ({$recommendedDims}). Print output may appear soft.";
        }

        $actualRatio = $height > 0 ? ($width / $height) : 0;
        if ($actualRatio > 0 && abs($actualRatio - $targetRatio) / $targetRatio > 0.35) {
            $roundedRatio = number_format($actualRatio, 2);
            $warnings[] = "Image aspect ratio ({$roundedRatio}:1) differs significantly from recommended {$recommendedDims}. Image will be fitted proportionally without stretching.";
        }

        return $warnings;
    }
}
