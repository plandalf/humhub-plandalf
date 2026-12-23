#!/bin/bash
set -eu
mkdir -p dist
cp README.md CHANGELOG.md plandalf/docs/
cp LICENSE plandalf/docs/LICENCE.md
zip -Xqr dist/plandalf-1.0.0.zip plandalf -x '*.DS_Store'
