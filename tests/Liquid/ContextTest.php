<?php

/*
 * This file is part of the Liquid package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @package Liquid
 */

namespace YouCan\Liquid;

class HundredCentes
{
    public function toLiquid()
    {
        return 100;
    }
}

class ToLiquidNotObject
{
    public function toLiquid()
    {
        return STDIN;
    }
}

class CentsDrop extends Drop
{
    public function amount()
    {
        return new HundredCentes();
    }
}

class NoToLiquid implements \Stringable
{
    public $answer = 42;

    private $name = null;

    public function name()
    {
        return 'example';
    }

    public function count(): int
    {
        return 1;
    }

    public function __toString(): string
    {
        return "forty two";
    }
}

class ToLiquidWrapper
{
    public $value = null;

    public function toLiquid()
    {
        return $this->value;
    }
}

class NestedObject
{
    public $property;
    public $value = -1;

    public function toLiquid()
    {
        // we intentionally made the value different so
        // that we could see where it is coming from
        return [
            'property' => $this->property,
            'value'    => 42,
        ];
    }
}

class CountableObject implements \Countable
{
    public function count()
    {
        return 2;
    }
}

class ToArrayObject
{
    public $property;
    public $value = -1;

    public function toArray()
    {
        // we intentionally made the value different so
        // that we could see where it is coming from
        return [
            'property' => $this->property,
            'value'    => 42,
        ];
    }
}

class GetSetObject
{
    public function field_exists($name)
    {
        return $name == 'answer';
    }

    public function get($prop)
    {
        if ($prop == 'answer') {
            return 42;
        }
    }
}

class GetSetMagic
{
    public function __get($prop)
    {
        if ($prop == 'prime') {
            return 2;
        }
    }
}


class HiFilter
{
    public Context $context;

    public function hi($value)
    {
        return $value . ' hi!';
    }
}

class GlobalFilter
{
    public Context $context;

    public function notice($value)
    {
        return "Global $value";
    }
}

class LocalFilter
{
    public Context $context;

    public function notice($value)
    {
        return "Local $value";
    }
}

class ContextTest extends TestCase
{
    /** @var Context */
    public $context;

    public function testScoping()
    {
        $this->context->push();
        $this->assertNull($this->context->pop());
    }

    /**
     */
    public function testNoScopeToPop()
    {
        $this->expectException(\YouCan\Liquid\LiquidException::class);

        $this->context->pop();
    }

    /**
     */
    public function testGetArray()
    {
        $this->expectException(\YouCan\Liquid\LiquidException::class);

        $this->context->get([]);
    }

    public function testGetNotVariable()
    {
        $data = [
            null                     => null,
            'null'                   => null,
            'true'                   => true,
            'false'                  => false,
            "'quoted_string'"        => 'quoted_string',
            '"double_quoted_string"' => "double_quoted_string",
        ];

        foreach ($data as $key => $expected) {
            $this->assertEquals($expected, $this->context->get($key));
        }

        $this->assertEquals(42.00, $this->context->get(42.00));
    }

    public function testVariablesNotExisting()
    {
        $this->assertNull($this->context->get('test'));
    }

    public function testVariableIsObjectWithNoToLiquid()
    {
        $this->context->set('test', new NoToLiquid());
        $this->assertEquals(42, $this->context->get('test.answer'));
        $this->assertEquals(1, $this->context->get('test.count'));
        $this->assertNull($this->context->get('test.invalid'));
        $this->assertEquals("forty two", $this->context->get('test'));
        $this->assertEquals("example", $this->context->get('test.name'));
    }

    public function testToLiquidNull()
    {
        $object = new ToLiquidWrapper();
        $this->context->set('object', $object);
        $this->assertNull($this->context->get('object.key'));
    }

    public function testToLiquidStringKeyMustBeNull()
    {
        $object = new ToLiquidWrapper();
        $object->value = 'foo';
        $this->context->set('object', $object);
        $this->assertNull($this->context->get('object.foo'));
        $this->assertNull($this->context->get('object.foo.bar'));
    }

    public function testNestedObject()
    {
        $object = new NestedObject();
        $object->property = new NestedObject();
        $this->context->set('object', $object);
        $this->assertEquals(42, $this->context->get('object.value'));
        $this->assertEquals(42, $this->context->get('object.property.value'));
        $this->assertNull($this->context->get('object.property.value.invalid'));
    }

    public function testToArrayObject()
    {
        $object = new ToArrayObject();
        $object->property = new ToArrayObject();
        $this->context->set('object', $object);
        $this->assertEquals(42, $this->context->get('object.value'));
        $this->assertEquals(42, $this->context->get('object.property.value'));
        $this->assertNull($this->context->get('object.property.value.invalid'));
    }

    public function testGetSetObject()
    {
        $this->context->set('object', new GetSetObject());
        $this->assertEquals(42, $this->context->get('object.answer'));
        $this->assertNull($this->context->get('object.invalid'));
    }

    public function testGetSetMagic()
    {
        $this->context->set('object', new GetSetMagic());
        $this->assertEquals(2, $this->context->get('object.prime'));
        $this->assertNull($this->context->get('object.invalid'));
    }

    public function testFinalVariableCanBeObject()
    {
        $this->context->set('test', (object) ['value' => (object) []]);
        $this->assertInstanceOf(\stdClass::class, $this->context->get('test.value'));
    }

    public function testVariables()
    {
        $this->context->set('test', 'test');
        $this->assertTrue($this->context->hasKey('test'));
        $this->assertFalse($this->context->hasKey('test.foo'));
        $this->assertEquals('test', $this->context->get('test'));

        // We add this text to make sure we can return values that evaluate to false properly
        $this->context->set('test_0', 0);
        $this->assertEquals('0', $this->context->get('test_0'));
    }

    public function testLengthQuery()
    {
        $this->context->set('numbers', [1, 2, 3, 4]);
        $this->assertEquals(4, $this->context->get('numbers.size'));
    }

    public function testStringLength()
    {
        $this->context->set('name', 'Foo Bar');
        $this->assertEquals(7, $this->context->get('name.size'));

        $this->context->set('name', 'テスト');
        $this->assertEquals(3, $this->context->get('name.size'));
    }

    public function testCountableLength()
    {
        $this->context->set('countable', new CountableObject());
        $this->assertEquals(2, $this->context->get('countable.size'));
    }

    public function testOverrideSize()
    {
        $this->context->set('hash', ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'size' => '5000']);
        $this->assertEquals(5000, $this->context->get('hash.size'));
    }

    public function testArrayFirst()
    {
        $this->context->set('array', [11, 'jack', 43, 74, 5, 'tom']);
        $this->assertEquals(11, $this->context->get('array.first'));
    }

    public function testFirstAndLastReadNestedProperties()
    {
        $this->context->set('products', [['name' => 'Tee', 'tags' => ['a', 'b']], ['name' => 'Cap', 'tags' => ['c']]]);

        $this->assertEquals('Tee', $this->context->get('products.first.name'));
        $this->assertEquals('Cap', $this->context->get('products.last.name'));
        $this->assertEquals('b', $this->context->get('products.first.tags.last'));
        $this->assertNull($this->context->get('products.first.missing'));
    }

    public function testJsonSerializableValuesCompareByValue()
    {
        $menu = fn(string $title) => new class ($title) extends Drop implements \JsonSerializable {
            public function __construct(private string $title) {}

            public function jsonSerialize(): array
            {
                return ['title' => $this->title];
            }
        };

        $template = new Template();
        $template->parse('{% for list in lists %}{% if list != main %}{{ forloop.index }}{% endif %}{% endfor %}');

        $this->assertEquals('2', $template->render(['lists' => [$menu('Main'), $menu('Footer')], 'main' => $menu('Main')]));
    }

    public function testDropHasTheContextInToLiquid()
    {
        $drop = fn() => new class extends Drop {
            public function toLiquid()
            {
                return $this->context->get('title');
            }
        };

        $template = new Template();
        $template->parse('{{ heading }}|{{ data.heading }}|{{ data.nested.size }}');

        $this->assertEquals('Shoes|Shoes|5', $template->render(['title' => 'Shoes', 'heading' => $drop(), 'data' => ['heading' => $drop(), 'nested' => $drop()]]));
    }

    public function testJsonSerializableValuesAreTruthyWithoutSerializing()
    {
        $drop = new class extends Drop implements \JsonSerializable {
            public function jsonSerialize(): array
            {
                throw new \LogicException('serialized');
            }
        };

        $template = new Template();
        $template->parse('{% if product %}yes{% endif %}{% unless product %}no{% endunless %}');

        $this->assertEquals('yes', $template->render(['product' => $drop]));
    }

    public function testContainsOnSerializableCollectionsKeepsStringSemantics()
    {
        $blocks = new class ([['type' => 'title'], ['type' => 'buy_button']]) implements \JsonSerializable {
            public function __construct(private array $items) {}

            public function jsonSerialize(): array
            {
                return $this->items;
            }

            public function __toString(): string
            {
                return json_encode($this->items);
            }
        };

        $template = new Template();
        $template->parse("{% if blocks contains 'buy_button' %}yes{% else %}no{% endif %}");

        $this->assertEquals('yes', $template->render(['blocks' => $blocks]));
    }

    public function testOverrideFirst()
    {
        $this->context->set('array', [11, 'jack', 43, 'first' => 74, 5, 'tom']);
        $this->assertEquals(74, $this->context->get('array.first'));
    }

    public function testArrayLast()
    {
        $this->context->set('array', [11, 'jack', 43, 74, 5, 'tom']);
        $this->assertEquals('tom', $this->context->get('array.last'));
    }

    public function testOverrideLast()
    {
        $this->context->set('array', [11, 'jack', 43, 'last' => 74, 5, 'tom']);
        $this->assertEquals(74, $this->context->get('array.last'));
    }

    public function testDeepValueNotObject()
    {
        $this->context->set('example', ['foo' => new ToLiquidNotObject()]);
        $this->assertNull($this->context->get('example.foo.bar'));
    }

    public function testHierchalData()
    {
        $this->context->set('hash', ['name' => 'tobi']);
        $this->assertEquals('tobi', $this->context->get('hash.name'));
    }

    public function testHierchalDataNoKey()
    {
        $this->context->set('hash', ['name' => 'tobi']);
        $this->assertNull($this->context->get('hash.no_key'));
    }

    public function testAddFilter()
    {
        $context = new Context(new Template());
        $context->addFilters(new HiFilter());
        $this->assertEquals('hi? hi!', $context->invoke('hi', 'hi?'));

        $context = new Context(new Template());
        $this->assertEquals('hi?', $context->invoke('hi', 'hi?'));

        $context->addFilters(new HiFilter());
        $this->assertEquals('hi? hi!', $context->invoke('hi', 'hi?'));
    }

    public function testOverrideGlobalFilter()
    {
        $template = new Template();
        $template->registerFilter(new GlobalFilter());

        $template->parse("{{'test' | notice }}");
        $this->assertEquals('Global test', $template->render());
        $this->assertEquals('Local test', $template->render([], new LocalFilter()));
    }

    public function testCallbackFilter()
    {
        $template = new Template();
        $template->registerFilter('foo', function ($arg) {
            return "Foo $arg";
        });

        $template->parse("{{'test' | foo }}");
        $this->assertEquals('Foo test', $template->render());
    }

    public function testAddItemInOuterScope()
    {
        $this->context->set('test', 'test');
        $this->context->push();
        $this->assertEquals('test', $this->context->get('test'));
        $this->context->pop();
        $this->assertEquals('test', $this->context->get('test'));
    }

    public function testAddItemInInnerScope()
    {
        $this->context->push();
        $this->context->set('test', 'test');
        $this->assertEquals('test', $this->context->get('test'));
        $this->context->pop();
        $this->assertNull($this->context->get('test'));
    }

    public function testSealedScopeKeepsGlobalAssignsInside()
    {
        $this->context->set('order', 'a,b');
        $this->context->push();
        $sealed = $this->context->seal();
        $this->context->set('order', ['a', 'b'], true);
        $this->assertEquals(['a', 'b'], $this->context->get('order'));
        $this->context->seal($sealed);
        $this->context->pop();
        $this->assertEquals('a,b', $this->context->get('order'));
    }

    public function testSealedScopeReadsOuterScopes()
    {
        $this->context->set('product', 'hat');
        $this->context->push();
        $sealed = $this->context->seal();
        $this->assertEquals('hat', $this->context->get('product'));
        $this->context->seal($sealed);
        $this->context->pop();
    }

    public function testIsolatedScopeReadsOnlyItselfAndTheGlobals()
    {
        $this->context->set('shop', 'acme');
        $this->context->set('secret', 'leak');
        $this->context->push();
        $this->context->set('product', 'hat');
        $this->context->push();
        $isolated = $this->context->isolate(['shop' => 'acme']);
        $this->context->set('block', 'title');
        $this->context->set('order', 'b', true);
        $this->context->push();
        $this->assertEquals(
            ['acme', null, null, 'title', 'b'],
            array_map(fn($key) => $this->context->get($key), ['shop', 'secret', 'product', 'block', 'order']),
        );
        $this->context->pop();
        $this->context->release($isolated);
        $this->context->pop();
        $this->assertEquals(['hat', 'leak', null], array_map(fn($key) => $this->context->get($key), ['product', 'secret', 'order']));
    }

    public function testMerge()
    {
        $this->context->merge(['test' => 'test']);
        $this->assertEquals('test', $this->context->get('test'));

        $this->context->merge(['test' => 'newvalue', 'foo' => 'bar']);
        $this->assertEquals('newvalue', $this->context->get('test'));
        $this->assertEquals('bar', $this->context->get('foo'));
    }

    public function testCents()
    {
        $this->context->merge(['cents' => new HundredCentes()]);
        $this->assertEquals(100, $this->context->get('cents'));
    }

    public function testNestedCents()
    {
        $this->context->merge(['cents' => ['amount' => new HundredCentes()]]);
        $this->assertEquals(100, $this->context->get('cents.amount'));

        $this->context->merge(['cents' => ['cents' => ['amount' => new HundredCentes()]]]);
        $this->assertEquals(100, $this->context->get('cents.cents.amount'));
    }

    public function testCentsThroughDrop()
    {
        $this->context->merge(['cents' => new CentsDrop()]);
        $this->assertEquals(100, $this->context->get('cents.amount'));
    }

    public function testCentsThroughDropNestedly()
    {
        $this->context->merge(['cents' => ['cents' => new CentsDrop()]]);
        $this->assertEquals(100, $this->context->get('cents.cents.amount'));

        $this->context->merge(['cents' => ['cents' => ['cents' => new CentsDrop()]]]);
        $this->assertEquals(100, $this->context->get('cents.cents.cents.amount'));
    }

    public function testGetNoOverride()
    {
        $_GET['test'] = '<script>alert()</script>';
        // Previously $_GET would override directly set values
        // It happend during class construction - we need to create a brand new instance right here
        $context = new Context(new Template());
        $context->set('test', 'test');
        $this->assertEquals('test', $context->get('test'));
    }

    public function testServerOnlyExposeWhitelistByDefault()
    {
        $_SERVER['AWS_SECRET_ACCESS_KEY'] = 'super_secret';

        $context = new Context(new Template());
        $this->assertNull($context->get('AWS_SECRET_ACCESS_KEY'));

        $context->set('AWS_SECRET_ACCESS_KEY', 'test');
        $this->assertEquals('test', $context->get('AWS_SECRET_ACCESS_KEY'));

        $_SERVER['FOO'] = 'foo';
        $_SERVER['BAR'] = 'bar';

        Liquid::set('SERVER_SUPERGLOBAL_WHITELIST', ['FOO']);

        $context = new Context(new Template());
        $this->assertEquals('foo', $context->get('FOO'));
        $this->assertNull($context->get('BAR'));

        $context->set('BAR', 'bar');
        $this->assertEquals('bar', $context->get('BAR'));
    }

    public function testServerExposedWhenRequested()
    {
        Liquid::set('EXPOSE_SERVER', true);

        $_SERVER['AWS_SECRET_ACCESS_KEY'] = 'super_secret';

        $context = new Context(new Template());
        $this->assertEquals('super_secret', $context->get('AWS_SECRET_ACCESS_KEY'));

        $context->set('AWS_SECRET_ACCESS_KEY', 'test');
        $this->assertEquals('super_secret', $context->get('AWS_SECRET_ACCESS_KEY'), '$_SERVER should take precedence in this case');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->context = new Context(new Template());
    }
}
