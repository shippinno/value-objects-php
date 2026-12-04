<?php

namespace Tanigami\ValueObjects\Geo;

use PHPUnit\Framework\TestCase;

class CountryTest extends TestCase
{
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
}
