<?php

namespace Tanigami\ValueObjects\Geo;

use Composer\InstalledVersions;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Intl\Countries;

class CountryTest extends TestCase
{
    /**
     * symfony/intl 5.4 の古い版（5.4.0 で確認）の地域データでの国名。
     * 許している範囲（^5.4）に入るので、5.x のときだけこの名前も認める。
     */
    private const INTL5_OLDER_NAMES = [
        'SH' => 'St. Helena',
        'TF' => 'French Southern Territories',
        'TR' => 'Turkey',
    ];

    public function testValidIsoCodeWorksAsFactoryMethod()
    {
        $country = Country::us();
        $this->assertSame('US', $country->isoCode());
        $this->assertSame('United States', $country->name());
    }

    public function testEqualsReturnsTrueIfIsoCodesAreSame()
    {
        $this->assertTrue(Country::us()->equals(Country::us()));
        $this->assertFalse(Country::us()->equals(Country::jp()));
    }

    public function testInvalidIsoCodeDoesNotWorkAsFactoryMethod()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid country code: XX');
        Country::xx();
    }

    /**
     * @dataProvider documentedIsoCodes
     */
    public function testEveryDocumentedFactoryMethodWorks(string $method)
    {
        $this->assertSame(strtoupper($method), Country::$method()->isoCode());
    }

    public function documentedIsoCodes(): array
    {
        $docComment = (new \ReflectionClass(Country::class))->getDocComment();
        preg_match_all('/@method static Country (\w+)/', $docComment, $matches);

        return array_map(function (string $method) {
            return [$method];
        }, array_combine($matches[1], $matches[1]));
    }

    /**
     * symfony/intl の版で国名が変わっていないことを固定する。
     * 期待値は symfony/intl 6.4.49・7.4.26 の結果（両者は同じ）。
     *
     * @dataProvider documentedCountryNames
     */
    public function testEveryDocumentedCountryHasExpectedName(string $isoCode, array $allowedNames)
    {
        $this->assertContains(Country::{strtolower($isoCode)}()->name(), $allowedNames);
    }

    public function testCountryNameFixtureCoversEveryDocumentedCode()
    {
        $this->assertEqualsCanonicalizing(
            array_map('strtoupper', array_keys($this->documentedIsoCodes())),
            array_keys($this->countryNameFixture())
        );
    }

    public function documentedCountryNames(): array
    {
        $isIntl5 = str_starts_with(InstalledVersions::getVersion('symfony/intl'), '5.');
        $cases = [];
        foreach ($this->countryNameFixture() as $isoCode => $name) {
            $allowedNames = [$name];
            if ($isIntl5 && isset(self::INTL5_OLDER_NAMES[$isoCode])) {
                $allowedNames[] = self::INTL5_OLDER_NAMES[$isoCode];
            }
            $cases[$isoCode] = [$isoCode, $allowedNames];
        }

        return $cases;
    }

    private function countryNameFixture(): array
    {
        return json_decode(
            file_get_contents(__DIR__.'/fixtures/country-names.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    /**
     * symfony/intl 5.4 以降の Countries は、国ではない地域のコードと
     * ユーザー割り当てのコード（XK）を持たない。symfony/intl 3.x では
     * 名前を引けていたが、生成できない。
     *
     * @dataProvider nonCountryRegionCodes
     */
    public function testNonCountryRegionCodeDoesNotWorkAsFactoryMethod(string $method)
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('Invalid country code: %s', strtoupper($method)));
        Country::$method();
    }

    public function nonCountryRegionCodes(): array
    {
        return [
            'Ascension Island' => ['ac'],
            'Diego Garcia' => ['dg'],
            'Ceuta & Melilla' => ['ea'],
            'Canary Islands' => ['ic'],
            'Tristan da Cunha' => ['ta'],
            'Kosovo' => ['xk'],
        ];
    }

    /**
     * symfony/intl 7 では SYMFONY_INTL_WITH_USER_ASSIGNED（または
     * Countries::withUserAssigned(true)）で XK が Countries に入るが、
     * 環境によらず生成できないままにする。
     */
    public function testUserAssignedCodeDoesNotWorkEvenIfIntlIncludesIt()
    {
        if (!method_exists(Countries::class, 'withUserAssigned')) {
            // symfony/intl 5.4・6.x には切り替えが無く、XK は常に Countries に無い
            $this->expectException(\InvalidArgumentException::class);
            Country::xk();
        }

        $previous = Countries::withUserAssigned();
        Countries::withUserAssigned(true);
        try {
            $this->assertTrue(Countries::exists('XK'), '前提: symfony/intl が XK を持つ状態にする');
            $this->expectException(\InvalidArgumentException::class);
            $this->expectExceptionMessage('Invalid country code: XK');
            Country::xk();
        } finally {
            Countries::withUserAssigned($previous);
        }
    }
}
