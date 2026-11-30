#!/bin/sh -

set -eux

root="$(cd "$(dirname "$0")/.." || exit 1; pwd)"
cd "${root}" || exit 1

case "${SANITIZER:-none}" in
    none)
        ;;
    asan)
        # Some tests have no assertions about leaks and only fail under LeakSanitizer, e.g. the
        # EventHttpRequest ownership: tests/76-self-ref-release, tests/77-http-conn-close-cb-free
        # and tests/79-dtor-http-*. Don't remove them as redundant.
        # fast_unwind_on_malloc=0: the fast unwinder loses the stack at frame-pointer-less
        # libraries (libcrypto on x86_64), which breaks matching ci/lsan.supp
        export ASAN_OPTIONS="${ASAN_OPTIONS:-detect_leaks=1:abort_on_error=1:fast_unwind_on_malloc=0}"
        export LSAN_OPTIONS="${LSAN_OPTIONS:-suppressions=${root}/ci/lsan.supp:print_suppressions=0}"
        ;;
    valgrind)
        # run-tests.php -m runs every test under Valgrind and fails the test if Valgrind
        # reports anything. Only the tests listed in ci/valgrind-tests.txt are run, see there.
        # Without the Zend memory manager Valgrind sees every allocation.
        export USE_ZEND_ALLOC=0
        run_tests_args="-m $(grep -v '^#' "${root}/ci/valgrind-tests.txt" | grep -v '^$' | tr '\n' ' ')"
        ;;
    *)
        echo "Unknown sanitizer: ${SANITIZER}" >&2
        exit 1
        ;;
esac

# shellcheck disable=SC2086
NO_INTERACTION=1 "${root}/run-tests.sh" ${run_tests_args:-}
