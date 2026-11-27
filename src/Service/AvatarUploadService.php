<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\PlayerRepositoryInterface;

/**
 * Zapisuje zdjęcie profilowe pod losową nazwą w katalogu publicznym,
 * a w bazie przechowuje tylko ścieżkę do pliku.
 */
final class AvatarUploadService
{
    public function __construct(
        private readonly AvatarValidator $validator,
        private readonly PlayerRepositoryInterface $players,
        private readonly string $uploadDir,
        private readonly string $publicPath,
    ) {
    }

    /**
     * @param mixed $file wpis z $_FILES (tablica z kluczami error, size, tmp_name)
     * @return string publiczna ścieżka nowego awatara, np. /uploads/avatars/3f2a….png
     * @throws AvatarUploadException
     */
    public function upload(int $userId, mixed $file): string
    {
        // Pole avatar[] (tablica plików) albo brak pola traktujemy jak brak pliku
        if (!is_array($file) || !is_int($file['error'] ?? null) || !is_string($file['tmp_name'] ?? null)) {
            throw new AvatarUploadException(AvatarUploadError::NoFile);
        }

        $extension = $this->validator->validate($file['error'], (int) ($file['size'] ?? 0), $file['tmp_name']);

        // Upewniamy się, że plik naprawdę przyszedł w tym żądaniu jako upload
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new AvatarUploadException(AvatarUploadError::UploadFailed);
        }

        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0755, true) && !is_dir($this->uploadDir)) {
            throw new AvatarUploadException(AvatarUploadError::UploadFailed);
        }

        // Losowa nazwa: nie da się jej zgadnąć ani nadpisać cudzego pliku,
        // a nazwa od użytkownika (np. "../../index.php") w ogóle nie jest używana
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
        $target = $this->uploadDir . '/' . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new AvatarUploadException(AvatarUploadError::UploadFailed);
        }

        chmod($target, 0644);

        $publicPath = $this->publicPath . '/' . $fileName;
        $previousPath = $this->players->findAvatarPath($userId);
        $this->players->updateAvatarPath($userId, $publicPath);
        $this->removeOldAvatar($previousPath);

        return $publicPath;
    }

    /** Usuwa poprzedni plik, ale tylko taki, który sami zapisaliśmy w katalogu awatarów. */
    private function removeOldAvatar(?string $previousPath): void
    {
        if ($previousPath === null || !str_starts_with($previousPath, $this->publicPath . '/')) {
            return;
        }

        $fileName = basename($previousPath);

        if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $fileName) === 1 && is_file($this->uploadDir . '/' . $fileName)) {
            unlink($this->uploadDir . '/' . $fileName);
        }
    }
}
