# Device

<img src="https://structure.hu/img/resist.png" alt="" align="left" height="70">

__Simple mobile detector for Symfony + Twig__  
[github.com/resist/device](https://github.com/resist/device/)  
© resist

---

Light-weight tool for mobile detection, not for 100% hit rate. 
Mobile detection based on [Fat Free Framework](https://fatfreeframework.com)'s [Audit class](https://github.com/bcosca/fatfree/blob/master/lib/audit.php).

## Install:

```shell
composer require resist/device
```

## Usage

Use `Device` as injected service and call `isMobile(): bool`.

Register optinal Twig `is_mobile()` function as extension:

```yaml
# config/service.yaml

resist\Device\Device:
resist\Device\TwigDevice:
        tags: [ 'twig.extension' ]
```        
