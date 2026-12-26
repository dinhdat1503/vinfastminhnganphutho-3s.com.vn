"""
Shared Production Guard for Python test suites that mutate WordPress DB on VinFast Minh Ngan.
"""
import os
import subprocess
import sys

TESTS_DIR = os.path.dirname(os.path.abspath(__file__))
WP_ROOT = os.path.abspath(os.path.join(TESTS_DIR, "../../../.."))
PHP_BIN = os.environ.get("PHP_BIN", "/home/dinhdat/.config/Local/lightning-services/php-8.2.29+0/bin/linux/bin/php")
PHP_ENV = {
    **os.environ,
    "LD_LIBRARY_PATH": os.environ.get("LD_LIBRARY_PATH", "/home/dinhdat/.config/Local/lightning-services/php-8.2.29+0/bin/linux/shared-libs"),
    "PHPRC": os.environ.get("PHPRC", "/home/dinhdat/Local Sites/vinfast-minh-ngan/run/conf/php"),
}


def assert_local_test_environment():
    guard_php = os.path.join(TESTS_DIR, "_production-guard.php")
    code = (
        f"require_once {repr(os.path.join(WP_ROOT, 'wp-load.php'))}; "
        f"require_once {repr(guard_php)};"
    )
    res = subprocess.run([PHP_BIN, "-r", code], env=PHP_ENV, capture_output=True, text=True)
    if res.returncode != 0:
        sys.stderr.write(res.stderr or res.stdout or "ABORT [Production Guard]\n")
        sys.exit(res.returncode if res.returncode != 0 else 2)
