<?php

namespace Otago\GroupedCMS\Tests;

use Otago\GroupedCMS\Extensions\GroupedCMSMenu;
use SilverStripe\Admin\LeftAndMain;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\FieldType\DBField;

class GroupedCMSMenuTest extends SapphireTest
{
    protected $usesDatabase = false;

    protected function setUp(): void
    {
        parent::setUp();
        Config::modify()->set(LeftAndMain::class, 'menu_groups_hidden_items', []);
        Config::modify()->set(LeftAndMain::class, 'menu_groups_also_active_for', []);
        Config::modify()->set(LeftAndMain::class, 'menu_groups_alphabetical_sorting', false);
        Config::modify()->set(LeftAndMain::class, 'menu_groups_segment_matching', false);
        GroupedCMSMenuTest_Admin::$current = '';
    }

    private function menu(array $groups): ArrayList
    {
        Config::modify()->set(LeftAndMain::class, 'menu_groups', $groups);
        $admin = GroupedCMSMenuTest_Admin::create();
        return $admin->GroupedMainMenu();
    }

    /** The shape of a rendered menu as nested arrays of titles, for readable assertions. */
    private function tree(ArrayList $menu): array
    {
        $out = [];
        foreach ($menu as $row) {
            if ($row->Children) {
                $out[(string) $row->Title] = $this->tree($row->Children);
            } else {
                $out[] = (string) $row->Title;
            }
        }
        return $out;
    }

    private function row(ArrayList $menu, string $title)
    {
        foreach ($menu as $row) {
            if ((string) $row->Title === $title) {
                return $row;
            }
            if ($row->Children) {
                $found = $this->row($row->Children, $title);
                if ($found) {
                    return $found;
                }
            }
        }
        return null;
    }

    public function testFlatConfigIsUnchanged(): void
    {
        $menu = $this->menu([
            'Selling' => ['priority' => 10, 'items' => ['A-Orders', 'A-Shop']],
            'Money' => ['priority' => 5, 'items' => ['A-Invoices', 'A-Domains']],
        ]);
        $this->assertSame([
            'Selling' => ['Orders', 'Shop'],
            'Money' => ['Invoices', 'Domains'],
            'Stock', 'Packs music', 'Packs sound', 'Photos', 'Shot list', 'Blog',
        ], $this->tree($menu));
        foreach ($menu as $row) {
            if ($row->Children) {
                foreach ($row->Children as $child) {
                    $this->assertNull($child->IsSubGroup);
                }
            }
        }
    }

    public function testNestedConfigKeepsDeclaredOrder(): void
    {
        $menu = $this->menu([
            'Selling' => ['items' => [
                'A-Orders',
                ['Packs' => ['items' => ['A-Music', 'A-Sound']]],
                'A-Shop',
                ['Photos' => ['icon_class' => 'font-icon-camera', 'items' => ['A-Stock', 'A-ShotList']]],
            ]],
        ]);
        $tree = $this->tree($menu);
        $this->assertSame([
            'Orders',
            'Packs' => ['Packs music', 'Packs sound'],
            'Shop',
            'Photos' => ['Stock', 'Shot list'],
        ], $tree['Selling']);
        $photos = $this->row($menu, 'Photos');
        $this->assertTrue((bool) $photos->IsSubGroup);
        $this->assertSame('Selling__Photos', (string) $photos->Code);
        $this->assertSame('font-icon-camera', $photos->Icon);
        $this->assertSame('admin/stock', $photos->Link);
    }

    public function testBadgesSumThroughSubGroupsAndAlertPropagates(): void
    {
        $menu = $this->menu([
            'Selling' => ['items' => [
                'A-Orders',
                ['Photos' => ['items' => ['A-Stock', 'A-ShotList']]],
            ]],
        ]);
        $photos = $this->row($menu, 'Photos');
        $this->assertSame('5', $photos->Badge, 'Stock 2 + Shot list 3');
        $this->assertSame('alert', $photos->BadgeTone);
        $selling = $this->row($menu, 'Selling');
        $this->assertSame('6', $selling->Badge, 'Orders 1 + Stock 2 + Shot list 3');
        $this->assertSame('alert', $selling->BadgeTone);
    }

    public function testActiveChainOpensSubGroupAndGroup(): void
    {
        GroupedCMSMenuTest_Admin::$current = 'A-ShotList';
        $menu = $this->menu([
            'Selling' => ['items' => [
                'A-Orders',
                ['Photos' => ['items' => ['A-Stock', 'A-ShotList']]],
                ['Packs' => ['items' => ['A-Music', 'A-Sound']]],
            ]],
        ]);
        $this->assertSame('current', $this->row($menu, 'Selling')->LinkingMode);
        $this->assertSame('current', $this->row($menu, 'Photos')->LinkingMode);
        $this->assertSame('', $this->row($menu, 'Packs')->LinkingMode);
        $this->assertSame('current', $this->row($menu, 'Shot list')->LinkingMode);
    }

    public function testOneItemSubGroupRendersAsItsItem(): void
    {
        $menu = $this->menu([
            'Selling' => ['items' => [
                'A-Orders',
                ['Photos' => ['items' => ['A-ShotList']]],
            ]],
        ]);
        $this->assertSame(['Orders', 'Shot list'], $this->tree($menu)['Selling']);
    }

    public function testHiddenItemInsideSubGroup(): void
    {
        Config::modify()->set(LeftAndMain::class, 'menu_groups_hidden_items', ['A-Stock']);
        $menu = $this->menu([
            'Selling' => ['items' => [
                'A-Orders',
                ['Photos' => ['items' => ['A-Stock', 'A-ShotList', 'A-Blog']]],
            ]],
        ]);
        $this->assertSame(['Orders', 'Photos' => ['Shot list', 'Blog']], $this->tree($menu)['Selling']);
    }

    public function testAlphabeticalSortingWithinSubGroups(): void
    {
        Config::modify()->set(LeftAndMain::class, 'menu_groups_alphabetical_sorting', true);
        $menu = $this->menu([
            'Selling' => ['items' => [
                'A-Shop',
                ['Photos' => ['items' => ['A-ShotList', 'A-Stock']]],
                'A-Orders',
            ]],
        ]);
        $this->assertSame(['Orders', 'Photos' => ['Shot list', 'Stock'], 'Shop'], $this->tree($menu)['Selling']);
    }

    /** The open state is drawn by the server: closed (and aria-expanded false) unless it holds the page. */
    public function testSubGroupRendersClosedUnlessCurrent(): void
    {
        GroupedCMSMenuTest_Admin::$current = 'A-ShotList';
        $menu = $this->menu([
            'Selling' => ['items' => [
                ['Packs' => ['items' => ['A-Music', 'A-Sound']]],
                ['Photos' => ['items' => ['A-Stock', 'A-ShotList']]],
            ]],
        ]);
        $html = fn ($row) => (string) $row->renderWith('Otago\\GroupedCMS\\Includes\\SubGroup');
        $packs = $html($this->row($menu, 'Packs'));
        $photos = $html($this->row($menu, 'Photos'));
        $this->assertMatchesRegularExpression('/<li class="[^"]*branded-menu__subgroup[^"]*"/', $packs);
        $this->assertDoesNotMatchRegularExpression('/<li class="[^"]*\\bopened\\b/', $packs, 'a sub-group off the current chain is drawn closed');
        $this->assertStringContainsString('aria-expanded="false"', $packs);
        $this->assertStringContainsString('aria-controls="Menu-Selling__Packs-children"', $packs);
        $this->assertMatchesRegularExpression('/<li class="[^"]*\\bcurrent\\b[^"]*\\bopened\\b/', $photos, 'the sub-group holding the page is drawn open');
        $this->assertStringContainsString('aria-expanded="true"', $photos);
        $this->assertStringContainsString('id="Menu-Selling__Photos-children"', $photos);
    }

    public function testDepthThreeIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('One level of sub-groups is supported');
        $this->menu([
            'Selling' => ['items' => [
                ['Photos' => ['items' => ['A-Stock', ['Deeper' => ['items' => ['A-ShotList']]]]]],
            ]],
        ]);
    }

    public function testSubGroupWithoutItemsIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('needs an `items:` list');
        $this->menu(['Selling' => ['items' => [['Photos' => ['icon_class' => 'x']]]]]);
    }
}

class GroupedCMSMenuTest_Admin extends LeftAndMain implements TestOnly
{
    public static string $current = '';

    private const ITEMS = [
        'A-Orders' => ['Orders', 'admin/orders', GroupedCMSMenuTest_BadgeOne::class],
        'A-Shop' => ['Shop', 'admin/shop', null],
        'A-Invoices' => ['Invoices', 'admin/invoices', null],
        'A-Domains' => ['Domains', 'admin/domains', null],
        'A-Stock' => ['Stock', 'admin/stock', GroupedCMSMenuTest_BadgeTwo::class],
        'A-Music' => ['Packs music', 'admin/music', null],
        'A-Sound' => ['Packs sound', 'admin/sound', null],
        'A-Photos' => ['Photos', 'admin/photos', null],
        'A-ShotList' => ['Shot list', 'admin/shot-list', GroupedCMSMenuTest_BadgeAlert::class],
        'A-Blog' => ['Blog', 'admin/blog', null],
    ];

    public function MainMenu($cached = true)
    {
        $list = ArrayList::create();
        foreach (self::ITEMS as $code => [$title, $url, $controller]) {
            $list->push(ArrayData::create([
                'Code' => DBField::create_field('Text', $code),
                'Title' => $title,
                'Link' => $url,
                'LinkingMode' => $code === self::$current ? 'current' : 'link',
                'MenuItem' => (object) ['controller' => $controller, 'url' => $url, 'priority' => 0],
            ]));
        }
        return $list;
    }

    public function Link($action = null)
    {
        return 'admin/test';
    }
}

class GroupedCMSMenuTest_BadgeOne implements TestOnly
{
    public static function menu_badge(): int
    {
        return 1;
    }
}

class GroupedCMSMenuTest_BadgeTwo implements TestOnly
{
    public static function menu_badge(): int
    {
        return 2;
    }
}

class GroupedCMSMenuTest_BadgeAlert implements TestOnly
{
    public static function menu_badge(): array
    {
        return ['value' => 3, 'tone' => 'alert'];
    }
}
