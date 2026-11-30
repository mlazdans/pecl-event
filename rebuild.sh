#!/bin/bash -
set -x
phpize --clean
phpize
#The following may be useful on Gentoo
#aclocal && libtoolize --force && autoreconf
#./configure --with-event-core --with-event-extra --with-event-openssl --with-event-ns='SomeNs' --enable-event-debug "$@"
./configure --with-event-core --with-event-extra --with-event-openssl --enable-event-debug "$@"
make clean

# Run make via bear locally to rebuild the compile_commands.json file
# for IDEs (e.g., Neovim with the ccls LSP)
if command -v bear >/dev/null 2>&1; then
    bear -- make

else
    make

fi
