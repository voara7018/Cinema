<?php
declare(strict_types=1);

namespace app\utils;

use RuntimeException;

final class TicketPdf
{
    private const WIDTH = 595;
    private const LEFT = 58;
    private const CONTENT_WIDTH = 479;

    /**
     * @param array<string, mixed> $confirmation
     */
    public static function generer(array $confirmation): string
    {
        $reservation = $confirmation['reservation'];
        $seance = $confirmation['seance'] ?? [];
        $billets = $confirmation['billets'];
        $titreLignes = self::lignes((string) ($seance['titre'] ?? 'Seance de cinema'), 46);
        $clientLignes = self::lignes((string) ($reservation['client_username'] ?? ''), 52);
        $emailLignes = self::lignes((string) ($reservation['client_email'] ?? ''), 60);
        $extraLignes = count($titreLignes) + count($clientLignes) + count($emailLignes) - 3;
        $height = max(660, 660 + max(0, $extraLignes) * 22 + count($billets) * 66);
        $commands = [];

        self::rect($commands, self::LEFT, 35, self::CONTENT_WIDTH, $height - 70, [0.75, 0.78, 0.82]);
        self::text($commands, 'CINEPLEX', self::LEFT, $height - 68, 23, true, [0.09, 0.13, 0.2]);
        self::text($commands, 'TICKET DE RESERVATION', self::LEFT, $height - 91, 10, true, [0.9, 0.35, 0.31]);

        $y = $height - 134;
        foreach ($titreLignes as $ligne) {
            self::text($commands, $ligne, self::LEFT, $y, 19, true);
            $y -= 23;
        }
        $y -= 4;
        self::text($commands, self::formatDate($seance['date_heure_debut'] ?? null), self::LEFT, $y, 12);
        $y -= 20;
        self::text($commands, 'Salle : ' . (string) ($seance['nom_salle'] ?? '—'), self::LEFT, $y, 12);
        $y -= 30;

        self::line($commands, self::LEFT, $y, self::WIDTH - self::LEFT, $y, [0.75, 0.78, 0.82], [3, 3]);
        $y -= 27;
        self::text($commands, 'RESERVATION', self::LEFT, $y, 10, true, [0.45, 0.49, 0.55]);
        $y -= 20;
        self::text($commands, 'Reference : ' . (string) $reservation['reference'], self::LEFT, $y, 12, true);
        $y -= 18;
        self::text($commands, 'Date : ' . self::formatDate($reservation['date_reservation'] ?? null), self::LEFT, $y, 11);
        $y -= 18;
        self::text(
            $commands,
            'Statut : ' . str_replace('_', ' ', ucfirst(strtolower((string) ($reservation['nom_statut'] ?? 'EN_ATTENTE')))),
            self::LEFT,
            $y,
            11
        );
        $y -= 18;
        foreach ($clientLignes as $index => $ligne) {
            self::text($commands, ($index === 0 ? 'Client : ' : '         ') . $ligne, self::LEFT, $y, 11);
            $y -= 16;
        }
        foreach ($emailLignes as $index => $ligne) {
            self::text($commands, ($index === 0 ? 'E-mail : ' : '         ') . $ligne, self::LEFT, $y, 11);
            $y -= 16;
        }
        $y -= 14;

        self::line($commands, self::LEFT, $y, self::WIDTH - self::LEFT, $y, [0.75, 0.78, 0.82], [3, 3]);
        $y -= 27;
        self::text($commands, 'BILLETS', self::LEFT, $y, 10, true, [0.45, 0.49, 0.55]);
        $y -= 23;

        foreach ($billets as $billet) {
            $place = (string) $billet['numero_rangee'] . (string) $billet['numero_siege'];
            self::text($commands, 'Place ' . $place . ' - ' . ucfirst(strtolower((string) $billet['nom_categorie'])), self::LEFT, $y, 12, true);
            self::text($commands, number_format((float) $billet['prix'], 0, ',', ' ') . ' MAD', self::WIDTH - self::LEFT - 105, $y, 12, true);
            $y -= 18;
            self::text($commands, 'Code billet : ' . (string) $billet['code_billet'], self::LEFT + 12, $y, 9, false, [0.4, 0.43, 0.48]);
            $y -= 29;
        }

        self::line($commands, self::LEFT, $y, self::WIDTH - self::LEFT, $y, [0.75, 0.78, 0.82], [3, 3]);
        $y -= 32;
        self::text($commands, 'TOTAL RESERVATION', self::LEFT, $y, 12, true);
        self::text(
            $commands,
            number_format((float) $confirmation['total'], 0, ',', ' ') . ' MAD',
            self::WIDTH - self::LEFT - 120,
            $y,
            14,
            true,
            [0.9, 0.35, 0.31]
        );
        $y -= 30;
        self::text($commands, 'Reservation enregistree - paiement non effectue sur cette page.', self::LEFT, $y, 9, false, [0.4, 0.43, 0.48]);
        $y -= 24;
        self::text($commands, 'Merci et bonne seance !', self::LEFT + 150, $y, 11, true);

        return self::document(implode("\n", $commands), $height);
    }

    /**
     * @param array<int, string> $commands
     * @param array{0: float, 1: float, 2: float} $color
     */
    private static function text(
        array &$commands,
        string $text,
        int $x,
        int $y,
        int $size,
        bool $bold = false,
        array $color = [0.09, 0.13, 0.2]
    ): void {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        if ($encoded === false) {
            throw new RuntimeException('Impossible d’encoder les informations du ticket PDF.');
        }
        $encoded = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $encoded) ?? '';
        $escaped = str_replace(
            ["\\", "(", ")", "\r", "\n", "\t"],
            ["\\\\", "\\(", "\\)", "\\r", "\\n", "\\t"],
            $encoded
        );
        $font = $bold ? 'F2' : 'F1';
        $commands[] = sprintf(
            "%.3f %.3f %.3f rg BT /%s %d Tf 1 0 0 1 %d %d Tm (%s) Tj ET",
            $color[0],
            $color[1],
            $color[2],
            $font,
            $size,
            $x,
            $y,
            $escaped
        );
    }

    /**
     * @param array<int, string> $commands
     * @param array{0: float, 1: float, 2: float} $color
     * @param array{0: int, 1: int} $dash
     */
    private static function line(
        array &$commands,
        int $x1,
        int $y1,
        int $x2,
        int $y2,
        array $color,
        array $dash = [0, 0]
    ): void {
        $commands[] = sprintf(
            "%.3f %.3f %.3f RG [%d %d] 0 d %d %d m %d %d l S [] 0 d",
            $color[0],
            $color[1],
            $color[2],
            $dash[0],
            $dash[1],
            $x1,
            $y1,
            $x2,
            $y2
        );
    }

    /**
     * Draw the ticket outline.
     *
     * @param array<int, string> $commands
     * @param array{0: float, 1: float, 2: float} $color
     */
    private static function rect(array &$commands, int $x, int $y, int $width, int $height, array $color): void
    {
        $commands[] = sprintf(
            "%.3f %.3f %.3f RG %d %d %d %d re S",
            $color[0],
            $color[1],
            $color[2],
            $x,
            $y,
            $width,
            $height
        );
    }

    private static function formatDate(mixed $date): string
    {
        if (!is_string($date) || $date === '') {
            return 'Date non renseignee';
        }

        $timestamp = strtotime($date);
        return $timestamp === false
            ? 'Date non renseignee'
            : date('d/m/Y', $timestamp) . ' à ' . date('H\\hi', $timestamp);
    }

    /**
     * @return array<int, string>
     */
    private static function lignes(string $value, int $maxLength): array
    {
        return $value === '' ? [''] : mb_str_split($value, $maxLength, 'UTF-8');
    }

    private static function document(string $stream, int $height): string
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %d %d] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
                self::WIDTH,
                $height
            ),
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($stream), $stream),
        ];

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF\n";

        return $pdf;
    }
}
