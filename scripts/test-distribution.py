"""The downloadable/no_update record must never be mistaken for a live rollout."""
import importlib.util
import unittest
from pathlib import Path

spec = importlib.util.spec_from_file_location('distribution', Path(__file__).with_name('check-distribution.py'))
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)

class DistributionTests(unittest.TestCase):
    version = '2.4.1'
    item = {'new_version': '2.4.1', 'package': 'https://downloads.wordpress.org/plugin/yournotify.2.4.1.zip'}

    def test_offered_release(self):
        self.assertTrue(module.offered_release({'plugins': {'yournotify/yournotify.php': self.item}}, self.version))

    def test_no_update_is_not_an_offer(self):
        self.assertFalse(module.offered_release({'plugins': [], 'no_update': {'yournotify/yournotify.php': self.item}}, self.version))

    def test_old_version_is_not_current(self):
        self.assertFalse(module.offered_release({'plugins': {'yournotify/yournotify.php': dict(self.item, new_version='2.3.0')}}, self.version))

    def test_package_must_match_release(self):
        self.assertFalse(module.offered_release({'plugins': {'yournotify/yournotify.php': dict(self.item, package='https://downloads.wordpress.org/plugin/yournotify.2.3.0.zip')}}, self.version))

if __name__ == '__main__':
    unittest.main()
