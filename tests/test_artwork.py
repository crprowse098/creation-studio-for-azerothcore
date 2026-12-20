# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
from artwork import validate_artwork
class ArtworkTest(unittest.TestCase):
    def test_bundled(self):
        validate_artwork(Path(__file__).resolve().parents[1]/'source/public')
