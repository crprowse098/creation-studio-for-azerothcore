# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
from pathlib import Path
import importlib
BANNERS=('azerothcore','quest','creature','worldboss','reference')
def pillow_version():
    """Check the Python interpreter actually running the installer."""
    importlib.invalidate_caches()
    try:
        from PIL import Image
        return Image.__version__
    except (ImportError, OSError):
        return None

def validate_artwork_preflight(directory):
    # Preflight is read-only. Check the bundle exists even on a clean host,
    # but defer decoding until apt has installed Pillow.
    for name in BANNERS:
        p=Path(directory)/(name+'-banner.webp')
        if not p.is_file():
            raise ValueError('Missing bundled banner: '+str(p))
    if pillow_version() is not None:
        validate_artwork(directory)

def validate_artwork(directory):
    from PIL import Image
    for name in BANNERS:
        p=Path(directory)/(name+'-banner.webp')
        with Image.open(p) as im:
            im.load()
            if im.format!='WEBP' or not 3 <= im.width/im.height < 8:
                raise ValueError('Invalid banner dimensions or format: '+str(p))
            rgba=im.convert('RGBA')
            for y in (0,rgba.height-1):
                row=[rgba.getpixel((x,y)) for x in range(rgba.width)]
                if sum(min(r,g,b)>=235 and a>240 for r,g,b,a in row)/len(row)>.95:
                    raise ValueError('White banner padding: '+str(p))
