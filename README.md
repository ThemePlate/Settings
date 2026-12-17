# ThemePlate Settings

Upgrading from 2.x? See [UPGRADE.md](UPGRADE.md).

## Usage

```php
use ThemePlate\Settings\OptionBox;

$options = new OptionBox( 'General Settings' );

$options->fields( $list )->location( $page )->create();
```
