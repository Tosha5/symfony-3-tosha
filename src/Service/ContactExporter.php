<?php

namespace App\Service;

use App\Entity\Contact;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Экспорт списка контактов в CSV-файл на диске (каталог var/exports).
 */
class ContactExporter
{
    public function __construct(
        #[Autowire('%app.export_directory%')]
        private readonly string $exportDirectory,
    ) {
    }

    /**
     * @param iterable<Contact> $contacts
     *
     * @return string абсолютный путь к созданному CSV-файлу
     */
    public function exportToCsv(iterable $contacts): string
    {
        if (!is_dir($this->exportDirectory) && !@mkdir($this->exportDirectory, 0775, true) && !is_dir($this->exportDirectory)) {
            throw new \RuntimeException(sprintf('Не удалось создать каталог для экспорта: %s', $this->exportDirectory));
        }

        $fileName = sprintf('contacts-%s-%s.csv', date('Ymd-His'), bin2hex(random_bytes(3)));
        $path = $this->exportDirectory.'/'.$fileName;

        $handle = @fopen($path, 'wb');
        if ($handle === false) {
            throw new \RuntimeException(sprintf('Не удалось открыть файл для записи: %s', $path));
        }

        try {
            // BOM для корректного открытия кириллицы в Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['ID', 'Имя', 'Фамилия', 'Телефон', 'E-mail', 'Компания', 'Категория', 'Теги'], ';');

            foreach ($contacts as $contact) {
                $tagNames = array_map(
                    static fn ($tag): string => (string) $tag->getName(),
                    $contact->getTags()->toArray()
                );

                fputcsv($handle, [
                    $contact->getId(),
                    $contact->getFirstName(),
                    $contact->getLastName(),
                    $contact->getPhone(),
                    $contact->getEmail() ?? '',
                    $contact->getCompany() ?? '',
                    $contact->getCategory()?->getName() ?? '',
                    implode(', ', $tagNames),
                ], ';');
            }
        } finally {
            fclose($handle);
        }

        return $path;
    }

    public function getExportDirectory(): string
    {
        return $this->exportDirectory;
    }
}
