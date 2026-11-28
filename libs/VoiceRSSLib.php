<?php

declare(strict_types=1);

/**
 * @addtogroup ttsvoicerss
 * @{
 *
 * @file          VoiceRSSLib.php
 *
 * @author        Michael Tröger <micha@nall-chan.net>
 * @copyright     2019 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.30
 */

namespace VoiceRSS;

/**
 * Namen der Instanz-Eigenschaften.
 */
class Property
{
    public const Apikey = 'Apikey';
    public const Language = 'Language';
    public const Voice = 'Voice';
    public const Speed = 'Speed';
    public const Codec = 'Codec';
    public const Sample = 'Sample';
    public const MediaDescription = 'MediaDescription';
    public const AllowAnyPath = 'AllowAnyPath';
    public const DailyLimit = 'DailyLimit';
}

/**
 * Namen der Instanz-Attribute.
 */
class Attribute
{
    /** Die Beschreibung der Instanz wurde bereits einmalig vorbelegt. */
    public const InfoWritten = 'InfoWritten';
    /** Tag (Y-m-d), auf den sich der Anfragezähler bezieht. */
    public const CounterDate = 'CounterDate';
}

/**
 * Idents der eigenen Objekte.
 */
class Ident
{
    public const Voice = 'Voice';
    public const RequestsToday = 'RequestsToday';
    public const RequestsRemaining = 'RequestsRemaining';
}

/**
 * Namen der Timer.
 */
class Timer
{
    /** Setzt den Anfragezähler um Mitternacht zurück. */
    public const ResetCounter = 'ResetCounter';
}

/**
 * Aktionen des Konfigurationsformulars und der Timer (Ident für RequestAction).
 */
class FormAction
{
    /** Sprache im Formular geändert, Stimmenauswahl aktualisieren. */
    public const LanguageChanged = 'LanguageChanged';
    /** Anfragezähler zurücksetzen (Timer um Mitternacht). */
    public const ResetCounter = 'ResetCounter';
}

/**
 * Namen von Formularfeldern ohne zugehörige Eigenschaft.
 */
class FormField
{
    public const TestText = 'TestText';
    public const TestButton = 'TestButton';
}

/**
 * Status-Codes der Instanz.
 */
class InstanceStatus
{
    public const Active = 102;
    public const NoApiKey = 104;
    public const InvalidApiKey = 201;
    public const SubscriptionLimit = 202;
    public const InvalidVoice = 203;
}

/**
 * Konstanten und Hilfsfunktionen für die VoiceRSS API.
 * Ohne Abhängigkeit zu Symcon, damit sie direkt getestet werden können.
 *
 * @see https://www.voicerss.org/api/
 */
class Api
{
    public const Url = 'https://api.voicerss.org/';

    /** Zeitlimit für den Verbindungsaufbau in Millisekunden. */
    public const ConnectTimeout = 5000;

    /** Zeitlimit für die gesamte Anfrage in Millisekunden (Texte bis 100 KB sind erlaubt). */
    public const Timeout = 20000;

    /** Präfix der Fehlermeldungen der API. */
    public const ErrorPrefix = 'ERROR: ';

    /** Unterordner im Symcon Datenverzeichnis für relative Dateinamen. */
    public const MediaFolder = 'media';

    /** Maximale Länge des Textes in Bytes laut API. */
    public const MaxTextLength = 100 * 1024;

    /** Erlaubter Bereich der Sprachgeschwindigkeit. */
    public const SpeedMin = -10;
    public const SpeedMax = 10;

    /** Unterstützte Codecs. */
    public const Codecs = ['MP3', 'WAV', 'AAC', 'OGG', 'CAF'];

    /**
     * Tägliche Anfragen der VoiceRSS-Pläne (Wert => Beschriftung), 0 = unbegrenzt.
     * Stand 11/2026 laut https://www.voicerss.org/pricing/.
     */
    public const DailyLimits = [
        350    => 'Free (350 per day)',
        1000   => 'Advanced (1,000 per day)',
        5500   => 'Premium (5,500 per day)',
        20000  => 'Premium Plus (20,000 per day)',
        100000 => 'Business (100,000 per day)',
        0      => 'Enterprise (unlimited)'
    ];

    /** MIME-Typen der Codecs (für den Download der Testansage). */
    public const MimeTypes = [
        'MP3' => 'audio/mpeg',
        'WAV' => 'audio/wav',
        'AAC' => 'audio/aac',
        'OGG' => 'audio/ogg',
        'CAF' => 'audio/x-caf'
    ];

    /** Geschlecht einer Stimme (zugleich Beschriftung im Formular, wird übersetzt). */
    public const Female = 'female';
    public const Male = 'male';

    /**
     * Unterstützte Sprachen mit ihren Stimmen (Name => Geschlecht), die erste Stimme ist die Standardstimme.
     * Stand 11/2026 laut https://www.voicerss.org/api/.
     */
    public const Languages = [
        'ar-eg' => ['Oda' => self::Female],
        'ar-sa' => ['Salim' => self::Male],
        'bg-bg' => ['Dimo' => self::Male],
        'ca-es' => ['Rut' => self::Female],
        'zh-cn' => ['Luli' => self::Female, 'Shu' => self::Female, 'Chow' => self::Female, 'Wang' => self::Male],
        'zh-hk' => ['Jia' => self::Female, 'Xia' => self::Female, 'Chen' => self::Male],
        'zh-tw' => ['Akemi' => self::Female, 'Lin' => self::Female, 'Lee' => self::Male],
        'hr-hr' => ['Nikola' => self::Male],
        'cs-cz' => ['Josef' => self::Male],
        'da-dk' => ['Freja' => self::Female],
        'nl-be' => ['Daan' => self::Male],
        'nl-nl' => ['Lotte' => self::Female, 'Bram' => self::Male],
        'en-au' => ['Zoe' => self::Female, 'Isla' => self::Female, 'Evie' => self::Female, 'Jack' => self::Male],
        'en-ca' => ['Rose' => self::Female, 'Clara' => self::Female, 'Emma' => self::Female, 'Mason' => self::Male],
        'en-gb' => ['Alice' => self::Female, 'Nancy' => self::Female, 'Lily' => self::Female, 'Harry' => self::Male],
        'en-in' => ['Eka' => self::Female, 'Jai' => self::Female, 'Ajit' => self::Male],
        'en-ie' => ['Oran' => self::Male],
        'en-us' => ['Linda' => self::Female, 'Amy' => self::Female, 'Mary' => self::Female, 'John' => self::Male, 'Mike' => self::Male],
        'fi-fi' => ['Aada' => self::Female],
        'fr-ca' => ['Emile' => self::Female, 'Olivia' => self::Female, 'Logan' => self::Female, 'Felix' => self::Male],
        'fr-fr' => ['Bette' => self::Female, 'Iva' => self::Female, 'Zola' => self::Female, 'Axel' => self::Male],
        'fr-ch' => ['Theo' => self::Male],
        'de-at' => ['Lukas' => self::Male],
        'de-de' => ['Hanna' => self::Female, 'Lina' => self::Female, 'Jonas' => self::Male],
        'de-ch' => ['Tim' => self::Male],
        'el-gr' => ['Neo' => self::Male],
        'he-il' => ['Rami' => self::Male],
        'hi-in' => ['Puja' => self::Female, 'Kabir' => self::Male],
        'hu-hu' => ['Mate' => self::Male],
        'id-id' => ['Intan' => self::Male],
        'it-it' => ['Bria' => self::Female, 'Mia' => self::Female, 'Pietro' => self::Male],
        'ja-jp' => ['Hina' => self::Female, 'Airi' => self::Female, 'Fumi' => self::Female, 'Akira' => self::Male],
        'ko-kr' => ['Nari' => self::Female],
        'ms-my' => ['Aqil' => self::Male],
        'nb-no' => ['Marte' => self::Female, 'Erik' => self::Male],
        'pl-pl' => ['Julia' => self::Female, 'Jan' => self::Male],
        'pt-br' => ['Marcia' => self::Female, 'Ligia' => self::Female, 'Yara' => self::Female, 'Dinis' => self::Male],
        'pt-pt' => ['Leonor' => self::Female],
        'ro-ro' => ['Doru' => self::Male],
        'ru-ru' => ['Olga' => self::Female, 'Marina' => self::Female, 'Peter' => self::Male],
        'sk-sk' => ['Beda' => self::Male],
        'sl-si' => ['Vid' => self::Male],
        'es-mx' => ['Juana' => self::Female, 'Silvia' => self::Female, 'Teresa' => self::Female, 'Jose' => self::Male],
        'es-es' => ['Camila' => self::Female, 'Sofia' => self::Female, 'Luna' => self::Female, 'Diego' => self::Male],
        'sv-se' => ['Molly' => self::Female, 'Hugo' => self::Male],
        'ta-in' => ['Sai' => self::Male],
        'th-th' => ['Ukrit' => self::Male],
        'tr-tr' => ['Omer' => self::Male],
        'vi-vn' => ['Chi' => self::Male]
    ];

    /**
     * Namen der Sprachen (Beschriftung im Formular, wird übersetzt).
     */
    public const LanguageNames = [
        'ar-eg' => 'Arabic (Egypt)',
        'ar-sa' => 'Arabic (Saudi Arabia)',
        'bg-bg' => 'Bulgarian',
        'ca-es' => 'Catalan',
        'zh-cn' => 'Chinese (China)',
        'zh-hk' => 'Chinese (Hong Kong)',
        'zh-tw' => 'Chinese (Taiwan)',
        'hr-hr' => 'Croatian',
        'cs-cz' => 'Czech',
        'da-dk' => 'Danish',
        'nl-be' => 'Dutch (Belgium)',
        'nl-nl' => 'Dutch (Netherlands)',
        'en-au' => 'English (Australia)',
        'en-ca' => 'English (Canada)',
        'en-gb' => 'English (Great Britain)',
        'en-in' => 'English (India)',
        'en-ie' => 'English (Ireland)',
        'en-us' => 'English (United States)',
        'fi-fi' => 'Finnish',
        'fr-ca' => 'French (Canada)',
        'fr-fr' => 'French (France)',
        'fr-ch' => 'French (Switzerland)',
        'de-at' => 'German (Austria)',
        'de-de' => 'German (Germany)',
        'de-ch' => 'German (Switzerland)',
        'el-gr' => 'Greek',
        'he-il' => 'Hebrew',
        'hi-in' => 'Hindi',
        'hu-hu' => 'Hungarian',
        'id-id' => 'Indonesian',
        'it-it' => 'Italian',
        'ja-jp' => 'Japanese',
        'ko-kr' => 'Korean',
        'ms-my' => 'Malay',
        'nb-no' => 'Norwegian',
        'pl-pl' => 'Polish',
        'pt-br' => 'Portuguese (Brazil)',
        'pt-pt' => 'Portuguese (Portugal)',
        'ro-ro' => 'Romanian',
        'ru-ru' => 'Russian',
        'sk-sk' => 'Slovak',
        'sl-si' => 'Slovenian',
        'es-mx' => 'Spanish (Mexico)',
        'es-es' => 'Spanish (Spain)',
        'sv-se' => 'Swedish',
        'ta-in' => 'Tamil',
        'th-th' => 'Thai',
        'tr-tr' => 'Turkish',
        'vi-vn' => 'Vietnamese'
    ];

    /**
     * Fehlermeldungen der API, welche den Instanzstatus ändern.
     * Alle anderen Fehler betreffen nur den einzelnen Aufruf (z.B. Sprache, Text).
     */
    public const StatusErrors = [
        'The API key is not available!'                                         => InstanceStatus::InvalidApiKey,
        'The API key is not specified!'                                         => InstanceStatus::InvalidApiKey,
        'The account is inactive!'                                              => InstanceStatus::InvalidApiKey,
        'The subscription is expired or requests count limitation is exceeded!' => InstanceStatus::SubscriptionLimit
    ];

    /**
     * Berechnet das verbleibende Tageskontingent.
     *
     * @param int $Limit    Tageslimit des Plans, 0 = unbegrenzt
     * @param int $Requests Anfragen heute
     *
     * @return int|null Verbleibende Anfragen (nicht negativ), null bei unbegrenztem Plan.
     */
    public static function RemainingRequests(int $Limit, int $Requests): ?int
    {
        if ($Limit <= 0) {
            return null;
        }
        return max(0, $Limit - $Requests);
    }

    /**
     * Liefert die Millisekunden bis kurz nach der nächsten Mitternacht (lokale Zeit).
     *
     * @param int $Now Aktueller Zeitstempel
     *
     * @return int Millisekunden bis Mitternacht plus 5 Sekunden Sicherheitsabstand.
     */
    public static function MillisecondsToMidnight(int $Now): int
    {
        return ((int) strtotime('tomorrow', $Now) - $Now + 5) * 1000;
    }

    /**
     * Prüft, ob ein Text SSML ist (beginnt mit dem Element speak, optional nach einer XML-Deklaration).
     *
     * @param string $Text Text
     *
     * @return bool True bei SSML.
     */
    public static function IsSsml(string $Text): bool
    {
        return (bool) preg_match('/^\s*(<\?xml[^>]*\?>\s*)?<speak[\s>\/]/i', $Text);
    }

    /**
     * Prüft anhand der Kernel-Revision, ob es sich um die Rust-Edition von Symcon handelt.
     * Die Rust-Edition liefert eine Revision mit dem Präfix 'rust-' (live geprüft, Symcon 9.1).
     * Sie verlangt gültiges UTF-8 als Rückgabewert von Instanz-Funktionen, Binärdaten sind dort nicht möglich.
     *
     * @param string $Revision Ergebnis von IPS_GetKernelRevision
     *
     * @return bool True bei der Rust-Edition.
     */
    public static function IsRustRevision(string $Revision): bool
    {
        return str_starts_with(strtolower($Revision), 'rust-');
    }

    /**
     * Liefert alle unterstützten Audio-Formate (Parameter f der API).
     *
     * @return string[] Formate, z.B. 8khz_8bit_mono
     */
    public static function Formats(): array
    {
        $Formats = [];
        foreach ([8, 11, 12, 16, 22, 24, 32, 44, 48] as $Rate) {
            foreach (['8bit', '16bit'] as $Bits) {
                foreach (['mono', 'stereo'] as $Channels) {
                    $Formats[] = $Rate . 'khz_' . $Bits . '_' . $Channels;
                }
            }
        }
        foreach (['alaw', 'ulaw'] as $Law) {
            foreach ([8, 11, 22, 44] as $Rate) {
                foreach (['mono', 'stereo'] as $Channels) {
                    $Formats[] = $Law . '_' . $Rate . 'khz_' . $Channels;
                }
            }
        }
        return $Formats;
    }

    /**
     * Prüft einen Codec und liefert ihn in der Schreibweise der API.
     *
     * @param string $Codec Codec, Groß-/Kleinschreibung egal
     *
     * @return string|null Codec oder null, wenn er nicht unterstützt wird.
     */
    public static function NormalizeCodec(string $Codec): ?string
    {
        $Codec = strtoupper(trim($Codec));
        return in_array($Codec, self::Codecs, true) ? $Codec : null;
    }

    /**
     * Prüft ein Audio-Format und liefert es in der Schreibweise der API.
     *
     * @param string $Format Format, Groß-/Kleinschreibung egal
     *
     * @return string|null Format oder null, wenn es nicht unterstützt wird.
     */
    public static function NormalizeFormat(string $Format): ?string
    {
        $Format = strtolower(trim($Format));
        return in_array($Format, self::Formats(), true) ? $Format : null;
    }

    /**
     * Prüft eine Sprache und liefert sie in der Schreibweise der API.
     *
     * @param string $Language Sprache, Groß-/Kleinschreibung egal, z.B. de-DE
     *
     * @return string|null Sprache oder null, wenn sie nicht unterstützt wird.
     */
    public static function NormalizeLanguage(string $Language): ?string
    {
        $Language = strtolower(trim($Language));
        return isset(self::Languages[$Language]) ? $Language : null;
    }

    /**
     * Prüft eine Stimme für eine Sprache und liefert sie in der Schreibweise der API.
     *
     * @param string $Voice    Stimme, Groß-/Kleinschreibung egal, leer für die Standardstimme
     * @param string $Language Sprache in der Schreibweise der API
     *
     * @return string|null Stimme ('' für die Standardstimme) oder null, wenn sie nicht zur Sprache passt.
     */
    public static function NormalizeVoice(string $Voice, string $Language): ?string
    {
        $Voice = trim($Voice);
        if ($Voice === '') {
            return '';
        }
        foreach (array_keys(self::Languages[$Language] ?? []) as $Known) {
            if (strcasecmp($Known, $Voice) === 0) {
                return $Known;
            }
        }
        return null;
    }

    /**
     * Prüft die Sprachgeschwindigkeit.
     *
     * @param int $Speed Geschwindigkeit
     *
     * @return bool True, wenn sie im erlaubten Bereich liegt.
     */
    public static function IsValidSpeed(int $Speed): bool
    {
        return ($Speed >= self::SpeedMin) && ($Speed <= self::SpeedMax);
    }

    /**
     * Prüft, ob ein Pfad innerhalb eines Verzeichnisses liegt.
     * Beide Pfade müssen bereits aufgelöst sein (realpath).
     * Unter Windows wird Groß-/Kleinschreibung nicht beachtet.
     *
     * @param string $Path      Aufgelöster Pfad
     * @param string $Directory Aufgelöstes Verzeichnis
     * @param bool   $CaseInsensitive Groß-/Kleinschreibung ignorieren (Standard: unter Windows)
     *
     * @return bool True, wenn der Pfad das Verzeichnis selbst ist oder darin liegt.
     */
    public static function IsInsideDirectory(string $Path, string $Directory, bool $CaseInsensitive = DIRECTORY_SEPARATOR === '\\'): bool
    {
        $Path = rtrim(str_replace('\\', '/', $Path), '/') . '/';
        $Directory = rtrim(str_replace('\\', '/', $Directory), '/') . '/';
        if ($CaseInsensitive) {
            $Path = strtolower($Path);
            $Directory = strtolower($Directory);
        }
        return str_starts_with($Path, $Directory);
    }

    /**
     * Liefert die Fehlermeldung einer API-Antwort.
     *
     * @param string $Response Antwort der API
     *
     * @return string|null Fehlermeldung ohne Präfix oder null, wenn die Antwort kein Fehler ist.
     */
    public static function ParseError(string $Response): ?string
    {
        if (!str_starts_with($Response, self::ErrorPrefix)) {
            return null;
        }
        return trim(substr($Response, strlen(self::ErrorPrefix)));
    }

    /**
     * Liefert den Instanzstatus zu einer Fehlermeldung der API.
     *
     * @param string $Error Fehlermeldung ohne Präfix
     *
     * @return int|null Neuer Status oder null, wenn der Fehler den Status nicht ändert.
     */
    public static function StatusForError(string $Error): ?int
    {
        return self::StatusErrors[$Error] ?? null;
    }

    /**
     * Ergänzt die zum Codec passende Dateiendung, sofern sie fehlt.
     *
     * @param string $Filename Dateiname
     * @param string $Codec    Codec (z.B. MP3)
     *
     * @return string Dateiname mit Endung
     */
    public static function AddFileExtension(string $Filename, string $Codec): string
    {
        $Extension = '.' . strtolower($Codec);
        if (!str_ends_with(strtolower($Filename), $Extension)) {
            $Filename .= $Extension;
        }
        return $Filename;
    }

    /**
     * Prüft ob ein Pfad absolut ist (Windows oder Linux).
     *
     * @param string $Path Pfad
     *
     * @return bool True bei absolutem Pfad.
     */
    public static function IsAbsolutePath(string $Path): bool
    {
        return (bool) preg_match('/^([A-Za-z]:)?[\\\\\\/]/', $Path);
    }

    /**
     * Ermittelt den vollständigen Pfad einer zu schreibenden Datei.
     * Relative Dateinamen werden im Ordner media des Symcon Datenverzeichnisses abgelegt
     * und dürfen diesen Ordner nicht verlassen.
     *
     * @param string $Filename  Dateiname, absolut oder relativ
     * @param string $KernelDir Symcon Datenverzeichnis (IPS_GetKernelDir)
     *
     * @return string|false Vollständiger Pfad, false bei ungültigem Dateinamen.
     */
    public static function ResolveFilename(string $Filename, string $KernelDir): string|false
    {
        $Filename = trim($Filename);
        if ($Filename === '') {
            return false;
        }
        if (self::IsAbsolutePath($Filename)) {
            return $Filename;
        }
        $Parts = preg_split('/[\\\\\\/]+/', $Filename);
        if (in_array('..', $Parts, true)) {
            return false;
        }
        return rtrim($KernelDir, '\\/') . DIRECTORY_SEPARATOR . self::MediaFolder . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $Parts);
    }

    /**
     * Liefert den relativen Dateinamen eines von diesem Modul befüllten Medienobjektes.
     *
     * @param int    $MediaID ID des Medienobjektes
     * @param string $Codec   Codec (z.B. MP3)
     *
     * @return string Relativer Dateiname (z.B. media/12345.mp3)
     */
    public static function MediaFilename(int $MediaID, string $Codec): string
    {
        return self::MediaFolder . DIRECTORY_SEPARATOR . $MediaID . '.' . strtolower($Codec);
    }

    /**
     * Prüft, ob ein Dateiname dem Schema von MediaFilename für dieses Medienobjekt entspricht
     * (gleiche ID, beliebige Endung).
     *
     * @param string $Filename Relativer Dateiname
     * @param int    $MediaID  ID des Medienobjektes
     *
     * @return bool True, wenn die Datei von diesem Modul für dieses Medienobjekt angelegt wurde.
     */
    public static function IsOwnMediaFilename(string $Filename, int $MediaID): bool
    {
        return (bool) preg_match('/^' . self::MediaFolder . '[\\\\\\/]' . $MediaID . '\.[A-Za-z0-9]+$/', $Filename);
    }
}

/* @} */
