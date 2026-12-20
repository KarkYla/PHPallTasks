<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class CoverStorage
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/var/covers')]
        private string $directory,
        private Filesystem $filesystem,
    ) {
    }

    public function save(UploadedFile $cover): string
    {
        $extension = 'jpg';
        if ($cover->getMimeType() === 'image/png') {
            $extension = 'png';
        }

        // У каждой загрузки своё имя, даже если исходные имена совпали.
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $cover->move($this->directory, $filename);

        return $filename;
    }

    public function path(string $filename): string
    {
        return $this->directory . '/' . $filename;
    }

    public function remove(?string $filename): bool
    {
        if ($filename === null) {
            return true;
        }

        try {
            $this->filesystem->remove($this->path($filename));

            return true;
        } catch (IOException) {
            return false;
        }
    }
}
