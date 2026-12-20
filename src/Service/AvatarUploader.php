<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Сохранение и удаление файлов аватаров контактов на диске.
 */
class AvatarUploader
{
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public function __construct(
        #[Autowire('%app.avatar_directory%')]
        private readonly string $targetDirectory,
    ) {
    }

    public function upload(UploadedFile $file): string
    {
        $this->ensureDirectoryExists();

        $extension = strtolower($file->guessExtension() ?? $file->getClientOriginalExtension());
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new FileException('Недопустимый тип файла изображения.');
        }

        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $baseName = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $baseName));
        $baseName = trim($baseName, '-') ?: 'avatar';

        $fileName = sprintf('%s-%s.%s', $baseName, bin2hex(random_bytes(8)), $extension);

        try {
            $file->move($this->targetDirectory, $fileName);
        } catch (FileException $e) {
            throw new FileException(sprintf('Не удалось сохранить файл аватара: %s', $e->getMessage()), 0, $e);
        }

        return $fileName;
    }

    public function delete(?string $fileName): void
    {
        if ($fileName === null || $fileName === '') {
            return;
        }

        $path = $this->targetDirectory.'/'.basename($fileName);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function getTargetDirectory(): string
    {
        return $this->targetDirectory;
    }

    private function ensureDirectoryExists(): void
    {
        if (is_dir($this->targetDirectory)) {
            return;
        }

        if (!@mkdir($this->targetDirectory, 0775, true) && !is_dir($this->targetDirectory)) {
            throw new FileException(sprintf('Не удалось создать каталог для загрузок: %s', $this->targetDirectory));
        }
    }
}
