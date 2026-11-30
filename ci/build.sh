#!/bin/sh

set -eux

case "${SANITIZER:-none}" in
    none)
        ;;
    asan)
        export CFLAGS="${CFLAGS:-} -fsanitize=address -fno-omit-frame-pointer -g -O0"
        export LDFLAGS="${LDFLAGS:-} -fsanitize=address"
        ;;
    valgrind)
        # Debug info for the line numbers in the Valgrind reports
        export CFLAGS="${CFLAGS:-} -g -O0"
        ;;
    *)
        echo "Unknown sanitizer: ${SANITIZER}" >&2
        exit 1
        ;;
esac

./rebuild.sh

make install
