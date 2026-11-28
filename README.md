# silverstripe-grouped-cms

Collapsible grouped navigation menu for the SilverStripe CMS sidebar.

Groups related admin sections under labelled, collapsible parent items with icons. When the sidebar is collapsed to icon-only mode, each group is one icon row that opens its first entry; a group listed first shows its entries (and its sub-groups' entries) directly in the rail.

## Requirements

- SilverStripe Admin ^3.0
- PHP ^8.1

## Installation

```bash
composer require otago/silverstripe-grouped-cms
```

## Usage

The extension registers itself automatically. Define groups in your project's YAML config:

```yaml
SilverStripe\Admin\LeftAndMain:
  menu_groups:
    Content:
      icon_class: font-icon-menu-pages
      items:
        - SilverStripe-CMS-Controllers-CMSMain
        - SilverStripe-AssetAdmin-Controller-AssetAdmin
    Settings:
      icon_class: font-icon-cog
      items:
        - SilverStripe-Admin-SecurityAdmin
        - SilverStripe-SiteConfig-SiteConfigLeftAndMain
        - SilverStripe-Reports-ReportAdmin
```

Admin class names use hyphens as namespace separators, e.g. `App\Admins\NewsAdmin` → `App-Admins-NewsAdmin`.

Items not listed in any group appear as flat (ungrouped) entries in the menu.

### Options

```yaml
SilverStripe\Admin\LeftAndMain:
  # Sort children alphabetically instead of by declaration order
  menu_groups_alphabetical_sorting: false
```

### Group priority

Add an optional `priority` key to a group to control its position relative to ungrouped items:

```yaml
  menu_groups:
    Content:
      icon_class: font-icon-menu-pages
      priority: 10
      items:
        - SilverStripe-CMS-Controllers-CMSMain
```

### Group options

Every option is per group and optional:

```yaml
SilverStripe\Admin\LeftAndMain:
  menu_groups:
    Money:
      icon_class: font-icon-credit-card   # default: font-icon-p-archive
      priority: 95                         # 0 counts as a priority
      keep_label: true                     # a one-item group keeps its own title and icon
      heading: 'Business'                  # a small heading above the group
      divider: true                        # a line above the group
      items:
        - App-Admins-InvoiceAdmin
```

A group with a single item normally renders as that item. With `keep_label: true` it keeps the group's title and icon, linking to its item.

### Badges

A section can show a count beside its menu entry. Give its `LeftAndMain` class a public static `menu_badge()`:

```php
public static function menu_badge(): int|array|null
{
    $count = Enquiry::get()->filter('Status', 'new')->count();

    // An int or string, or ['value' => …, 'tone' => 'alert'|'info'] for a coloured pill.
    // null, 0 or '' shows nothing.
    return $count ?: null;
}
```

A group's header shows the total of its items' numeric badges while it is closed, so a count is never hidden inside a collapsed group (an `alert` tone carries to the header). An extension on `LeftAndMain` can change any badge with `updateMenuBadge(&$badge, $code)`. The menu is built on every CMS page, so keep `menu_badge()` cheap or cache it.

Before badges, the usual way was to append the count to `menu_title()`, which also put it in page titles and breadcrumbs.

### Hiding items

List menu codes under `menu_groups_hidden_items` to leave them off the menu. They stay registered and reachable by URL; this is the YAML equivalent of `CMSMenu::remove_menu_item()`:

```yaml
SilverStripe\Admin\LeftAndMain:
  menu_groups_hidden_items:
    - SilverStripe-CampaignAdmin-CampaignAdmin
    - SilverStripe-VersionedAdmin-ArchiveAdmin
```

### Active item

```yaml
SilverStripe\Admin\LeftAndMain:
  # Match the current URL on a path-segment boundary, so /admin/social-posts no longer
  # highlights /admin/social. Off by default (the CMS matches any prefix).
  menu_groups_segment_matching: true
  # While a hidden or secondary section is open, keep another entry highlighted.
  menu_groups_also_active_for:
    App-Admins-SocialDashboardAdmin:
      - App-Admins-SocialPostAdmin
```

### Open groups

Clicking a group's header opens and closes the group (in the collapsed icon rail it still opens the group's first item). By default only the group holding the current section is opened on each page. With

```yaml
SilverStripe\Admin\LeftAndMain:
  menu_groups_remember_open: true
```

groups opened by hand stay open, several at once, and are remembered in the browser's `localStorage` between page loads (if storage is unavailable they last until the next page load).

### The group in the page title

```yaml
SilverStripe\Admin\LeftAndMain:
  menu_groups_group_in_title: true
```

names the open section's group above its title in the page header (`Selling / To review`), so where you are in the menu shows on the page too.

### Sub-groups (1.3)

A group's `items` can hold sub-groups beside plain menu codes, when a group has grown long or mixes kinds of thing:

```yaml
SilverStripe\Admin\LeftAndMain:
  menu_groups:
    Selling:
      icon_class: font-icon-cart
      items:
        - App-Admins-ReviewAdmin
        - Shop:
            items:
              - App-Admins-ShopBoardAdmin
              - App-Admins-ShopOrderAdmin
        - Packs:
            icon_class: font-icon-p-gallery-alt   # optional; sub-groups are a label row by default
            items:
              - App-Admins-MusicPackAdmin
              - App-Admins-SoundPackAdmin
```

- A sub-group keeps its place in the group's order, and its entries keep theirs (or are sorted by title with `menu_groups_alphabetical_sorting`).
- It is drawn closed (›) unless it holds the current section (⌄) or, with `menu_groups_remember_open`, was left open by hand. Its header is a quieter row (small capitals, a leading chevron) that opens and closes it, with `aria-expanded` and `aria-controls`. In the collapsed icon rail it opens its first entry; in a group listed first, whose entries show in the rail, its entries show expanded.
- Counts sum upwards: a sub-group's header shows its entries' total while it is closed, and the group's header shows everything beneath it. An `alert` tone carries up both levels.
- The section you are in opens its sub-group and its group, and with `menu_groups_group_in_title` the page header names the whole chain (`Selling / Packs / Music packs`).
- `menu_groups_hidden_items`, `menu_groups_also_active_for` and `menu_groups_segment_matching` work inside sub-groups, and `menu_groups_remember_open` remembers sub-groups too.
- A sub-group left with one visible entry is drawn as that entry, as a one-entry group is.
- **One level only.** A sub-group's `items` must be menu codes; a sub-group inside a sub-group, or one without `items`, throws an `InvalidArgumentException` naming it, rather than drawing a menu nobody can use.

A sub-group's translation key is `GroupedCmsMenuLabel.<Group>__<Sub>` (`Selling__Packs`).

### Colours

The sidebar is drawn from CSS custom properties set on `.cms-menu`, so a site changes its brand colour or adds a dark theme by setting them, without fighting the package's selectors:

```css
.cms .cms-menu {
    --gcms-accent: #6b3fa0;        /* the current section's pill, the active group's title */
    --gcms-accent-text: #fff;
}
html.dark .cms .cms-menu {
    --gcms-bg: #191d21; --gcms-text: #dde3ea; --gcms-muted: #929dab; --gcms-line: #3d434d;
    --gcms-hover: rgba(255,255,255,.06); --gcms-accent-soft: rgba(108,180,245,.14);
    --gcms-badge-bg: rgba(255,255,255,.12); --gcms-badge-text: #dde3ea;
}
```

`--gcms-bg`, `--gcms-text`, `--gcms-muted`, `--gcms-line`, `--gcms-hover`, `--gcms-accent`, `--gcms-accent-text`, `--gcms-accent-soft`, `--gcms-badge-bg`, `--gcms-badge-text` and `--gcms-alert` are the whole set.

## How it works

- **`GroupedCMSMenu`** extends `LeftAndMain` and adds `GroupedMainMenu()` / `BrandedMainMenu()` methods
- The template `LeftAndMain_MenuList.ss` calls `$BrandedMainMenu` instead of `$MainMenu`
- Items in multi-item groups render as collapsible parent rows with a child list; a sub-group renders as a collapsible row inside it (`templates/Otago/GroupedCMS/Includes/SubGroup.ss`)
- Single-item groups (or ungrouped items) render as normal flat rows
- The JS (`cms-menu.js`) keeps the open/active state in sync across PJAX navigations, opens and closes a group when its header is clicked, and (with `menu_groups_remember_open`) remembers groups opened by hand
- `menu_badge()` counts are summed onto closed group headers

## Changelog

### 1.3.0
- Sub-groups: one level of nesting inside a group, with counts and "you are here" carried up, remembered open state, the chain in the page title, and a clear error for deeper nesting or a sub-group without items.
- PHPUnit tests (`tests/GroupedCMSMenuTest.php`).
- A 1.2 configuration renders the same menu HTML, byte for byte.

### 1.2.0
The current place is obvious; colours are tokens; the badge notice fixed (see "Upgrading to 1.2").

### 1.1.0
Badges, hidden items, remembered open groups, segment matching; header click fixes.

### 1.0.0
First stable release.

## Tests

Run from a Silverstripe project that has this module installed:

```bash
vendor/bin/phpunit --bootstrap vendor/silverstripe/framework/tests/bootstrap.php vendor/otago/silverstripe-grouped-cms/tests
```

## Upgrading to 1.2

1.2 redraws the sidebar so the current place is obvious:

- The current section is a filled pill in the accent colour, whether it is a top-level entry, a group's entry or an icon in the collapsed rail. Before, it was a faint tint on a faint background.
- The group holding it shows its title, icon and guide line in the accent colour, with a soft fill while the group is closed. Groups that are merely open (with `menu_groups_remember_open`) stay plain, so open and active no longer look alike.
- A group's entries hang off a guide line under the group's icon instead of sitting in a white box.
- Rows are one flex line (icon, title, count, chevron) instead of absolutely placed icons. Titles no longer wrap: a long one ends in "…" and its full text is the tooltip. Rows are 38px (34px for entries) instead of about 50px, so a long menu fits a laptop screen; on a phone they stay 44px or more to tap.
- The JS keeps the active group's `current` class right after PJAX navigation, and scrolls the current entry into view when the menu is longer than the window.
- Fix: a `menu_badge()` on a section no longer raises "Indirect modification of overloaded property" (a fatal error page in dev mode), from passing the menu item's `Code` by reference to `updateMenuBadge`.

If your site restyled the menu with its own selectors, move those colours to the tokens above.

## Upgrading from 1.0

Nothing changes unless you opt in, except these fixes:

- A group header click now opens or closes the group. On Silverstripe Admin 3 it navigated to the group's first item, so a group could only be opened by leaving the page.
- A group without `icon_class` falls back to `font-icon-p-archive` (the CMS icon font); `far fa-folder-open` needed FontAwesome, which the CMS does not load.
- `priority: 0` is honoured instead of being treated as unset.
- A group title is made safe for its HTML id and translation key: `Music & art` becomes `Music_art` (`GroupedCmsMenuLabel.Music_art`). A title of letters, digits, `_` and `-`, with spaces as before, keeps its key.
- The group header links to its first item in the configured order.
- The chevron uses the icon font's `font-icon-right-open` and turns down when open, instead of swapping glyphs by `content`.
- The expanded sidebar's fixed width (240px since 1.2) applies from 768px up; below that the CMS's own drawer width is used.
