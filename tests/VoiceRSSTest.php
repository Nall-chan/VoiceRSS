<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';
include_once __DIR__ . '/../libs/VoiceRSSLib.php';

use PHPUnit\Framework\TestCase;
use VoiceRSS\Api;
use VoiceRSS\Attribute;
use VoiceRSS\FormAction;
use VoiceRSS\FormField;
use VoiceRSS\Ident;
use VoiceRSS\InstanceStatus;
use VoiceRSS\Property;

class VoiceRSSTest extends TestCase
{
    private const ModuleID = '{133A6F0D-464E-4FAD-8620-02DB0AB9BFD1}';
    private const Prefix = 'TTSV';

    public function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        parent::setUp();
    }

    //################# lib

    public function testAddFileExtension(): void
    {
        $this->assertSame('Test.mp3', Api::AddFileExtension('Test', 'MP3'));
        $this->assertSame('Test.mp3', Api::AddFileExtension('Test.mp3', 'MP3'));
        $this->assertSame('Test.MP3', Api::AddFileExtension('Test.MP3', 'MP3'));
        $this->assertSame('Test.mp3.bak.mp3', Api::AddFileExtension('Test.mp3.bak', 'MP3'));
        $this->assertSame('C:\\audio.mp3s\\x.wav', Api::AddFileExtension('C:\\audio.mp3s\\x', 'WAV'));
    }

    public function testIsAbsolutePath(): void
    {
        $this->assertTrue(Api::IsAbsolutePath('C:\\Temp\\a.mp3'));
        $this->assertTrue(Api::IsAbsolutePath('c:/Temp/a.mp3'));
        $this->assertTrue(Api::IsAbsolutePath('/var/lib/symcon/a.mp3'));
        $this->assertTrue(Api::IsAbsolutePath('\\\\server\\share\\a.mp3'));
        $this->assertFalse(Api::IsAbsolutePath('a.mp3'));
        $this->assertFalse(Api::IsAbsolutePath('sub/a.mp3'));
        $this->assertFalse(Api::IsAbsolutePath('C:a.mp3'));
    }

    public function testResolveFilename(): void
    {
        $Kernel = 'K' . DIRECTORY_SEPARATOR;
        $Media = 'K' . DIRECTORY_SEPARATOR . 'media' . DIRECTORY_SEPARATOR;
        $this->assertSame($Media . 'a.mp3', Api::ResolveFilename('a.mp3', $Kernel));
        $this->assertSame($Media . 'a.mp3', Api::ResolveFilename('a.mp3', 'K'));
        $this->assertSame($Media . 'sub' . DIRECTORY_SEPARATOR . 'a.mp3', Api::ResolveFilename('sub/a.mp3', $Kernel));
        $this->assertSame($Media . 'sub' . DIRECTORY_SEPARATOR . 'a.mp3', Api::ResolveFilename('sub\\a.mp3', $Kernel));
        $this->assertSame('C:\\Temp\\a.mp3', Api::ResolveFilename('C:\\Temp\\a.mp3', $Kernel));
        $this->assertSame('/tmp/a.mp3', Api::ResolveFilename('/tmp/a.mp3', $Kernel));
        $this->assertFalse(Api::ResolveFilename('', $Kernel));
        $this->assertFalse(Api::ResolveFilename('  ', $Kernel));
        $this->assertFalse(Api::ResolveFilename('../a.mp3', $Kernel));
        $this->assertFalse(Api::ResolveFilename('sub\\..\\..\\a.mp3', $Kernel));
        $this->assertSame($Media . '..a.mp3', Api::ResolveFilename('..a.mp3', $Kernel));
    }

    public function testParseError(): void
    {
        $this->assertSame('The API key is not available!', Api::ParseError('ERROR: The API key is not available!'));
        $this->assertNull(Api::ParseError("RIFF\x00\x00WAVE"));
        $this->assertNull(Api::ParseError(''));
    }

    public function testStatusForError(): void
    {
        $this->assertSame(InstanceStatus::InvalidApiKey, Api::StatusForError('The API key is not available!'));
        $this->assertSame(InstanceStatus::InvalidApiKey, Api::StatusForError('The account is inactive!'));
        $this->assertSame(InstanceStatus::SubscriptionLimit, Api::StatusForError('The subscription is expired or requests count limitation is exceeded!'));
        $this->assertNull(Api::StatusForError('The language does not support!'));
    }

    public function testMediaFilename(): void
    {
        $File = Api::MediaFilename(12345, 'MP3');
        $this->assertSame('media' . DIRECTORY_SEPARATOR . '12345.mp3', $File);
        $this->assertTrue(Api::IsOwnMediaFilename($File, 12345));
        $this->assertTrue(Api::IsOwnMediaFilename('media/12345.wav', 12345));
        $this->assertTrue(Api::IsOwnMediaFilename('media\\12345.ogg', 12345));
        $this->assertFalse(Api::IsOwnMediaFilename('media/123456.wav', 12345));
        $this->assertFalse(Api::IsOwnMediaFilename('media/12345.wav', 1234));
        $this->assertFalse(Api::IsOwnMediaFilename('media/Ansage.mp3', 12345));
        $this->assertFalse(Api::IsOwnMediaFilename('other/12345.mp3', 12345));
    }

    //################# Instanz

    public function testNewInstanceWritesInfoOnce(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->assertSame($Intf->Translate('Register at https://www.voicerss.org/'), IPS_GetObject($Iid)['ObjectInfo']);
        $this->assertTrue($Intf->GetPersistence()['attributes'][Attribute::InfoWritten]);
        $this->assertSame(InstanceStatus::NoApiKey, IPS_GetInstance($Iid)['InstanceStatus']);

        IPS_SetInfo($Iid, 'Eigene Beschreibung');
        IPS_ApplyChanges($Iid);
        $this->assertSame('Eigene Beschreibung', IPS_GetObject($Iid)['ObjectInfo']);
    }

    public function testApplyChangesWithApiKey(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc']));
        IPS_ApplyChanges($Iid);
        $this->assertSame(InstanceStatus::Active, IPS_GetInstance($Iid)['InstanceStatus']);
    }

    public function testMigrateMarksExistingInstance(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        // Persistenz einer Instanz der Version 2.22 (ohne Attribute)
        $Old = json_encode([
            'configuration' => ['Apikey' => 'abc', 'Codec' => 'MP3', 'Language' => 'de-de', 'Sample' => '8khz_8bit_mono', 'Speed' => 0, 'Voice' => ''],
            'attributes'    => new stdClass()
        ]);
        $New = json_decode($Intf->Migrate($Old), true);
        $this->assertTrue($New['attributes'][Attribute::InfoWritten]);
        $this->assertTrue($New['configuration'][Property::AllowAnyPath]);
        $this->assertSame('abc', $New['configuration']['Apikey']);

        // Bereits migriert: keine Änderung
        $this->assertSame('', $Intf->Migrate(json_encode($New)));
    }

    public function testMigrateKeepsAllowAnyPathOfUser(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $Data = ['configuration' => ['Apikey' => 'abc', Property::AllowAnyPath => false], 'attributes' => [Attribute::InfoWritten => true]];
        $this->assertSame('', $Intf->Migrate(json_encode($Data)));
    }

    public function testNewInstanceDoesNotAllowAnyPath(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        $this->assertFalse(json_decode(IPS_GetConfiguration($Iid), true)[Property::AllowAnyPath]);
    }

    public function testIsInsideDirectory(): void
    {
        $this->assertTrue(Api::IsInsideDirectory('C:\\ProgramData\\Symcon\\media', 'C:\\ProgramData\\Symcon', false));
        $this->assertTrue(Api::IsInsideDirectory('C:\\ProgramData\\Symcon', 'C:\\ProgramData\\Symcon\\', false));
        $this->assertTrue(Api::IsInsideDirectory('c:\\programdata\\symcon\\media', 'C:\\ProgramData\\Symcon', true));
        $this->assertFalse(Api::IsInsideDirectory('c:\\programdata\\symcon\\media', 'C:\\ProgramData\\Symcon', false));
        $this->assertFalse(Api::IsInsideDirectory('C:\\ProgramData\\Symcon2', 'C:\\ProgramData\\Symcon', false));
        $this->assertFalse(Api::IsInsideDirectory('C:\\Temp', 'C:\\ProgramData\\Symcon', false));
        $this->assertTrue(Api::IsInsideDirectory('/var/lib/symcon/media', '/var/lib/symcon/', false));
        $this->assertFalse(Api::IsInsideDirectory('/var/lib/symcon-old', '/var/lib/symcon', false));
    }

    public function testNormalizeParameters(): void
    {
        $this->assertCount(52, Api::Formats());
        $this->assertCount(49, Api::Languages);
        $this->assertSame(100, array_sum(array_map('count', Api::Languages)));
        $this->assertSame('MP3', Api::NormalizeCodec('mp3'));
        $this->assertNull(Api::NormalizeCodec('FLAC'));
        $this->assertSame('44khz_16bit_stereo', Api::NormalizeFormat('44KHZ_16bit_Stereo'));
        $this->assertSame('alaw_22khz_mono', Api::NormalizeFormat('alaw_22khz_mono'));
        $this->assertNull(Api::NormalizeFormat('alaw_12khz_mono'));
        $this->assertSame('de-de', Api::NormalizeLanguage('de-DE'));
        $this->assertNull(Api::NormalizeLanguage('xx-xx'));
        $this->assertSame('Jonas', Api::NormalizeVoice('jonas', 'de-de'));
        $this->assertSame('', Api::NormalizeVoice(' ', 'de-de'));
        $this->assertNull(Api::NormalizeVoice('John', 'de-de'));
        $this->assertTrue(Api::IsValidSpeed(-10));
        $this->assertTrue(Api::IsValidSpeed(10));
        $this->assertFalse(Api::IsValidSpeed(11));
        $this->assertFalse(Api::IsValidSpeed(-11));
    }

    public static function InvalidParameterProvider(): array
    {
        // Format, Codec, Language, Speed, Voice, Meldung, Werte für die Meldung
        return [
            'format'   => ['48khz_24bit_mono', 'MP3', 'de-de', 0, '', 'Invalid format: %s', ['48khz_24bit_mono']],
            'codec'    => ['8khz_8bit_mono', 'FLAC', 'de-de', 0, '', 'Invalid codec: %s', ['FLAC']],
            'language' => ['8khz_8bit_mono', 'MP3', 'de', 0, '', 'Invalid language: %s', ['de']],
            'speed'    => ['8khz_8bit_mono', 'MP3', 'de-de', 11, '', 'Invalid speed: %d (allowed %d to %d).', [11, -10, 10]],
            'voice'    => ['8khz_8bit_mono', 'MP3', 'de-de', 0, 'John', 'Invalid voice %s for language %s.', ['John', 'de-de']]
        ];
    }

    #[PHPUnit\Framework\Attributes\DataProvider('InvalidParameterProvider')]
    public function testInvalidParameters(string $Format, string $Codec, string $Language, int $Speed, string $Voice, string $Message, array $Values): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->expectOutputString(sprintf($Intf->Translate($Message), ...$Values) . PHP_EOL);
        $this->assertFalse($Intf->GetBase64DataContentEx('Hallo', $Format, $Codec, $Language, $Speed, $Voice));
    }

    public function testTextTooLong(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->expectOutputString(sprintf($Intf->Translate('Text is too long (max. %d KB).'), 100) . PHP_EOL);
        $this->assertFalse($Intf->GetBase64DataContent(str_repeat('a', Api::MaxTextLength + 1)));
    }

    public function testStatusInvalidVoice(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc', Property::Voice => 'John']));
        IPS_ApplyChanges($Iid);
        $this->assertSame(InstanceStatus::InvalidVoice, IPS_GetInstance($Iid)['InstanceStatus']);
        IPS_SetConfiguration($Iid, json_encode([Property::Voice => 'jonas']));
        IPS_ApplyChanges($Iid);
        $this->assertSame(InstanceStatus::Active, IPS_GetInstance($Iid)['InstanceStatus']);
    }

    public function testPathOutsideKernelDirNotAllowed(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        // Das Verzeichnis dieser Tests liegt außerhalb des Kernel-Verzeichnisses der Stubs (Temp-Ordner).
        $this->expectOutputString(sprintf($Intf->Translate('Path outside of the Symcon data directory is not allowed: %s'), realpath(__DIR__)) . PHP_EOL);
        $this->assertFalse($Intf->GenerateFile('Hallo', __DIR__ . DIRECTORY_SEPARATOR . 'Test'));
    }

    public function testPathEscapeWithDotsNotAllowed(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        // Absoluter Pfad, der per '..' aus dem Kernel-Verzeichnis herausführt.
        $File = realpath(IPS_GetKernelDir()) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'Test';
        $this->expectOutputString(sprintf($Intf->Translate('Path outside of the Symcon data directory is not allowed: %s'), realpath(dirname($File))) . PHP_EOL);
        $this->assertFalse($Intf->GenerateFile('Hallo', $File));
    }

    public function testMigrateWithoutAttributes(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $New = json_decode($Intf->Migrate(json_encode(['configuration' => ['Apikey' => '']])), true);
        $this->assertTrue($New['attributes'][Attribute::InfoWritten]);
    }

    public function testMigrateNewInstance(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->assertSame('', $Intf->Migrate(''));
        $this->assertSame('', $Intf->Migrate('{}'));
        $this->assertSame('', $Intf->Migrate('{"configuration":{},"attributes":{}}'));
    }

    public function testErrorWithoutApiKey(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->expectOutputString($Intf->Translate('Api-Key not set.') . PHP_EOL);
        $this->assertFalse($Intf->GetBase64DataContent('Hallo'));
    }

    public function testDeprecatedDataContentLogsWarning(): void
    {
        IPS\LogServer::reset();
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $Error = $Intf->Translate('Api-Key not set.') . PHP_EOL;
        $this->expectOutputString($Error . $Error);
        $this->assertFalse($Intf->GetDataContent('Hallo'));
        $this->assertFalse($Intf->GetDataContentEx('Hallo', '8khz_8bit_mono', 'MP3', 'de-de', 0, ''));
        $Messages = IPS\LogServer::getLogMessages((string) $Iid);
        $this->assertCount(2, $Messages);
        $this->assertSame(KL_WARNING, $Messages[0]['Type']);
        $this->assertSame(
            sprintf($Intf->Translate('%s is deprecated and will be removed in version %s. Please use %s instead.'), 'TTSV_GetDataContent', '2.40', 'TTSV_GetBase64DataContent'),
            $Messages[0]['Message']
        );
        $this->assertStringContainsString('TTSV_GetBase64DataContentEx', $Messages[1]['Message']);
    }

    public function testErrorEmptyText(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->expectOutputString($Intf->Translate('Text is empty.') . PHP_EOL);
        $this->assertFalse($Intf->GetBase64DataContent('  '));
    }

    public function testErrorInvalidFilename(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->expectOutputString($Intf->Translate('Invalid filename.') . PHP_EOL);
        $this->assertFalse($Intf->GenerateFile('Hallo', '../Test'));
    }

    public function testErrorMissingDirectory(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $Dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'VoiceRSS_missing_' . uniqid();
        $this->expectOutputString(sprintf($Intf->Translate('Directory does not exist: %s'), $Dir) . PHP_EOL);
        $this->assertFalse($Intf->GenerateFile('Hallo', $Dir . DIRECTORY_SEPARATOR . 'Test'));
    }

    public function testErrorMediaObjectNotExists(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->expectOutputString($Intf->Translate('Media object does not exist.') . PHP_EOL);
        $this->assertFalse($Intf->GenerateMediaObject('Hallo', 59999));
    }

    public function testErrorWrongMediaType(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $MediaID = IPS_CreateMedia(MEDIATYPE_IMAGE);
        $this->expectOutputString($Intf->Translate('Media object is not of type sound.') . PHP_EOL);
        $this->assertFalse($Intf->GenerateMediaObject('Hallo', $MediaID));
    }

    public function testOwnMediaObjectIsFound(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        // Eigenes Medienobjekt vom falschen Typ: Es muss gefunden und abgelehnt werden.
        $MediaID = IPS_CreateMedia(MEDIATYPE_IMAGE);
        IPS_SetParent($MediaID, $Iid);
        IPS_SetIdent($MediaID, Ident::Voice);
        $this->expectOutputString($Intf->Translate('Media object is not of type sound.') . PHP_EOL);
        $this->assertFalse($Intf->GenerateMediaObject('Hallo', 0));
    }

    public function testAllTextsTranslated(): void
    {
        $Locale = json_decode(file_get_contents(__DIR__ . '/../TTSVoiceRSS/locale.json'), true)['translations']['de'];
        $Code = file_get_contents(__DIR__ . '/../TTSVoiceRSS/module.php');
        preg_match_all('/->Translate\(\'([^\']+)\'\)/', $Code, $Matches);
        foreach (array_merge($Matches[1], array_keys(Api::StatusErrors), array_values(Api::LanguageNames), array_values(Api::DailyLimits), [Api::Female, Api::Male]) as $Text) {
            $this->assertArrayHasKey($Text, $Locale, 'Missing translation: ' . $Text);
        }
        $Form = json_decode(file_get_contents(__DIR__ . '/../TTSVoiceRSS/form.json'), true);
        foreach ($Form['status'] as $Status) {
            $this->assertArrayHasKey($Status['caption'], $Locale, 'Missing translation: ' . $Status['caption']);
        }
    }

    public function testLanguageNamesMatchLanguages(): void
    {
        $this->assertSame(array_keys(Api::Languages), array_keys(Api::LanguageNames));
        foreach (Api::Languages as $Code => $Voices) {
            $this->assertNotEmpty($Voices, $Code);
            foreach ($Voices as $Gender) {
                $this->assertContains($Gender, [Api::Female, Api::Male], $Code);
            }
        }
    }

    public function testConfigurationFormOptions(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc', Property::Voice => 'Jonas']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $Form = json_decode($Intf->GetConfigurationForm(), true);

        $Language = self::FindFormItem($Form, Property::Language);
        $this->assertCount(49, $Language['options']);
        $this->assertContains('de-de', array_column($Language['options'], 'value'));
        $Captions = array_column($Language['options'], 'caption');
        $Sorted = $Captions;
        usort($Sorted, 'strcasecmp');
        $this->assertSame($Sorted, $Captions);
        $this->assertStringContainsString(FormAction::LanguageChanged, $Language['onChange']);

        $Voice = self::FindFormItem($Form, Property::Voice);
        $this->assertSame(['', 'Hanna', 'Lina', 'Jonas'], array_column($Voice['options'], 'value'));
        $this->assertSame(sprintf($Intf->Translate('Default voice (%s)'), 'Hanna'), $Voice['options'][0]['caption']);
        $this->assertSame('Jonas (' . $Intf->Translate('male') . ')', $Voice['options'][3]['caption']);
    }

    public function testConfigurationFormShowsInvalidVoice(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc', Property::Voice => 'John']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $Voice = self::FindFormItem(json_decode($Intf->GetConfigurationForm(), true), Property::Voice);
        $this->assertSame(['', 'Hanna', 'Lina', 'Jonas', 'John'], array_column($Voice['options'], 'value'));
        $this->assertSame(sprintf($Intf->Translate('%s (invalid for this language)'), 'John'), $Voice['options'][4]['caption']);
    }

    public function testRequestActionLanguageChanged(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->expectOutputString('');
        $Intf->RequestAction(FormAction::LanguageChanged, json_encode([Property::Language => 'en-us', Property::Voice => 'Jonas']));
    }

    public function testIsSsml(): void
    {
        $this->assertTrue(Api::IsSsml('<speak version="1.0" xml:lang="de-DE">Hallo</speak>'));
        $this->assertTrue(Api::IsSsml("  \r\n<speak>Hallo</speak>"));
        $this->assertTrue(Api::IsSsml('<SPEAK>Hallo</SPEAK>'));
        $this->assertTrue(Api::IsSsml('<?xml version="1.0"?><speak>Hallo</speak>'));
        $this->assertFalse(Api::IsSsml('Hallo <speak>Welt</speak>'));
        $this->assertFalse(Api::IsSsml('<speaker>Hallo'));
        $this->assertFalse(Api::IsSsml('Hallo'));
    }

    public function testMimeTypesForAllCodecs(): void
    {
        $this->assertSame(Api::Codecs, array_keys(Api::MimeTypes));
    }

    public function testRemainingRequests(): void
    {
        $this->assertSame(350, Api::RemainingRequests(350, 0));
        $this->assertSame(1, Api::RemainingRequests(350, 349));
        $this->assertSame(0, Api::RemainingRequests(350, 400));
        $this->assertNull(Api::RemainingRequests(0, 10));
    }

    public function testMillisecondsToMidnight(): void
    {
        $Now = mktime(23, 59, 0, 11, 28, 2026);
        $this->assertSame(65000, Api::MillisecondsToMidnight($Now));
        $Now = mktime(0, 0, 0, 11, 28, 2026);
        $this->assertSame((86400 + 5) * 1000, Api::MillisecondsToMidnight($Now));
    }

    public function testCounterVariables(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc']));
        IPS_ApplyChanges($Iid);
        $Today = @IPS_GetObjectIDByIdent(Ident::RequestsToday, $Iid);
        $Remaining = @IPS_GetObjectIDByIdent(Ident::RequestsRemaining, $Iid);
        $this->assertNotFalse($Today);
        $this->assertNotFalse($Remaining);
        $this->assertSame(0, GetValue($Today));
        $this->assertSame(350, GetValue($Remaining));
        $this->assertSame(VARIABLE_PRESENTATION_VALUE_PRESENTATION, IPS_GetVariable($Today)['VariablePresentation']['PRESENTATION']);

        // Anderer Plan: Restkontingent folgt dem Limit
        IPS_SetConfiguration($Iid, json_encode([Property::DailyLimit => 1000]));
        IPS_ApplyChanges($Iid);
        $this->assertSame(1000, GetValue($Remaining));

        // Unbegrenzt: Variable des Restkontingents entfällt
        IPS_SetConfiguration($Iid, json_encode([Property::DailyLimit => 0]));
        IPS_ApplyChanges($Iid);
        $this->assertFalse(@IPS_GetObjectIDByIdent(Ident::RequestsRemaining, $Iid));
        $this->assertNotFalse(@IPS_GetObjectIDByIdent(Ident::RequestsToday, $Iid));
    }

    public function testResetCounterTimerAction(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $Today = IPS_GetObjectIDByIdent(Ident::RequestsToday, $Iid);
        $this->expectOutputString('');
        $Intf->RequestAction(FormAction::ResetCounter, true);
        $this->assertSame(0, GetValue($Today));
        $this->assertSame(date('Y-m-d'), $Intf->GetPersistence()['attributes'][Attribute::CounterDate]);
    }

    public function testIsRustVersion(): void
    {
        $this->assertTrue(Api::IsRustVersion('10.0'));
        $this->assertTrue(Api::IsRustVersion('10.1'));
        $this->assertTrue(Api::IsRustVersion('11.0'));
        $this->assertFalse(Api::IsRustVersion('9.1'));
        $this->assertFalse(Api::IsRustVersion('9.10'));
        $this->assertFalse(Api::IsRustVersion('5.2'));
        $this->assertFalse(Api::IsRustVersion(''));
    }

    public function testConfigurationFormTestButton(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_SetConfiguration($Iid, json_encode([Property::Apikey => 'abc', Property::Codec => 'WAV']));
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $Form = json_decode($Intf->GetConfigurationForm(), true);
        $Text = self::FindFormItem(['elements' => $Form['actions']], FormField::TestText);
        $this->assertSame($Intf->Translate('This is a test of the VoiceRSS text to speech service.'), $Text['value']);
        $Button = self::FindFormItem(['elements' => $Form['actions']], FormField::TestButton);
        $this->assertSame('VoiceRSS-Test.wav', $Button['download']);
        $Script = implode("\n", $Button['onClick']);
        $this->assertStringContainsString(self::Prefix . '_GetBase64DataContent($id, $' . FormField::TestText . ')', $Script);
        $this->assertStringContainsString('data:audio/wav;base64,', $Script);
        $this->assertStringNotContainsString('base64_encode', $Script);
        // Das Skript muss gültiges PHP sein.
        $this->assertNotFalse(@token_get_all('<?php ' . $Script, TOKEN_PARSE));
    }

    public function testRequestActionInvalidIdent(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        IPS_ApplyChanges($Iid);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->expectOutputString(sprintf($Intf->Translate('Invalid ident: %s'), 'Foo') . PHP_EOL);
        $Intf->RequestAction('Foo', '');
    }

    public function testInstanceFunctionsDoNotCollideWithPhp(): void
    {
        foreach ((new ReflectionClass('TTSVoiceRSS'))->getMethods(ReflectionMethod::IS_PUBLIC) as $Method) {
            if ($Method->getDeclaringClass()->getName() !== 'TTSVoiceRSS') {
                continue;
            }
            $Function = self::Prefix . '_' . $Method->getName();
            if (function_exists($Function)) {
                $this->assertFalse((new ReflectionFunction($Function))->isInternal(), $Function . ' collides with a PHP function');
            }
        }
    }

    /**
     * Liefert ein Element aus den RowLayouts des Formulars.
     */
    private static function FindFormItem(array $Form, string $Name): array
    {
        foreach ($Form['elements'] as $Element) {
            foreach ($Element['items'] ?? [] as $Item) {
                if (($Item['name'] ?? '') === $Name) {
                    return $Item;
                }
            }
        }
        self::fail('Form item not found: ' . $Name);
    }
}
