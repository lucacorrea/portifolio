"""V1.34 replaces the V1.30 separate contingency page; run the shared-screen DOM test."""
from pathlib import Path
import runpy
runpy.run_path(str(Path(__file__).with_name('same_screen_offline.py')),run_name='__main__')
