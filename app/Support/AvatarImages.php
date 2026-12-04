<?php

namespace App\Support;

class AvatarImages
{
    public static function toJpeg(string $contents): ?string
    {
        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);

        $canvas = imagecreatetruecolor($width, $height);

        if ($canvas === false) {
            return null;
        }

        $background = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $width, $height, (int) $background);
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);
        unset($source);

        ob_start();
        $encoded = imagejpeg($canvas, null, 90);
        $jpeg = ob_get_clean();
        unset($canvas);

        if (! $encoded || ! is_string($jpeg) || $jpeg === '') {
            return null;
        }

        return $jpeg;
    }
}
