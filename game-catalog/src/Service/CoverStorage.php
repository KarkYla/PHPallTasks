<?php

namespace App\Service;

use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class CoverStorage
{
    private string $directory;
    private Filesystem $filesystem;

    public function __construct(string $directory, Filesystem $filesystem)
    {
        $this->directory = $directory;
        $this->filesystem = $filesystem;
    }

    public function save(UploadedFile $cover): string
    {
        // Форма уже проверила, что это JPEG или PNG.
        $extension = 'jpg';
        if ($cover->getMimeType() === 'image/png') {
            $extension = 'png';
        }

        // Случайное имя нужно, чтобы файлы не перезаписывали друг друга.
        $randomBytes = random_bytes(16);
        $filename = bin2hex($randomBytes) . '.' . $extension;
        $cover->move($this->directory, $filename);

        return $filename;
    }

    public function getPath(string $filename): string
    {
        return $this->directory . '/' . $filename;
    }

    public function remove(?string $filename): bool
    {
        // Игра может быть без обложки.
        if ($filename === null) {
            return true;
        }

        $path = $this->getPath($filename);

        try {
            $this->filesystem->remove($path);
        } catch (IOException) {
            return false;
        }

        return true;
    }
}
