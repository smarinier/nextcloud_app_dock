# SPDX-FileCopyrightText: 2026 Sebastien Marinier <seb@smarinier.net>
# SPDX-License-Identifier: AGPL-3.0-or-later

# Builds and packages the app for the Nextcloud app store.
#
# Dependencies: make, Node.js >= 22.14 with npm, rsync, tar, openssl (signature only).
#
# The package is signed when $(cert_dir)/app_dock.key and $(cert_dir)/app_dock.crt
# exist (see https://nextcloudappstore.readthedocs.io/en/latest/developer.html):
#
#    make appstore cert_dir=/path/to/certificates

app_name=$(notdir $(CURDIR))
version=$(shell sed -n 's:.*<version>\(.*\)</version>.*:\1:p' appinfo/info.xml)
build_directory=$(CURDIR)/build
build_tools_directory=$(build_directory)/tools
source_build_directory=$(build_directory)/artifacts/source
appstore_build_directory=$(build_directory)/artifacts/appstore
appstore_package_name=$(build_directory)/artifacts/$(app_name)-$(version).tar.gz
cert_dir=$(HOME)/.nextcloud/certificates
occ=$(CURDIR)/../../occ
npm=$(shell which npm 2> /dev/null)

all: build

# Installs the npm dependencies and compiles the front end
.PHONY: build
build: npm-init
	$(npm) run build

.PHONY: npm-init
npm-init:
	$(npm) ci

.PHONY: dev
dev: npm-init
	$(npm) run dev

.PHONY: watch
watch: npm-init
	$(npm) run watch

.PHONY: lint
lint:
	$(npm) run lint
	$(npm) run stylelint

# Removes the build artifacts
.PHONY: clean
clean:
	rm -rf $(build_directory)

# Same as clean but also removes the dependencies and the compiled front end
.PHONY: distclean
distclean: clean
	rm -rf node_modules js

# Builds the source and app store packages
.PHONY: dist
dist:
	make source
	make appstore

# Builds the source package, without the dependencies
.PHONY: source
source: clean
	mkdir -p $(source_build_directory)
	tar -czf $(source_build_directory)/$(app_name)-$(version).tar.gz \
		--exclude-vcs \
		--exclude="./build" \
		--exclude="./node_modules" \
		--exclude="./js" \
		-C $(CURDIR) .

# Builds the package for the app store, signed when the certificate is available
.PHONY: appstore
appstore: clean build
	mkdir -p $(appstore_build_directory)
	rsync -a \
		--exclude="/build" \
		--exclude="/node_modules" \
		--exclude="/src" \
		--exclude="/tests" \
		--exclude=".git*" \
		--exclude="/.nvmrc" \
		--exclude="/eslint.config.js" \
		--exclude="/stylelint.config.js" \
		--exclude="/package.json" \
		--exclude="/package-lock.json" \
		--exclude="/vite.config.mjs" \
		--exclude="/Makefile" \
		--exclude="/BOOKMARK.md" \
		--exclude="/CLAUDE.md" \
		--exclude="/js/*.map" \
		--exclude="/js/*.map.license" \
		$(CURDIR)/ $(appstore_build_directory)/$(app_name)
	@if [ -f $(cert_dir)/$(app_name).key ] && [ -f $(cert_dir)/$(app_name).crt ]; then \
		echo "Signing the app files…"; \
		php $(occ) integrity:sign-app \
			--privateKey=$(cert_dir)/$(app_name).key \
			--certificate=$(cert_dir)/$(app_name).crt \
			--path=$(appstore_build_directory)/$(app_name); \
	fi
	tar -czf $(appstore_package_name) -C $(appstore_build_directory) $(app_name)
	@if [ -f $(cert_dir)/$(app_name).key ]; then \
		echo "Signature of the package for the app store:"; \
		openssl dgst -sha512 -sign $(cert_dir)/$(app_name).key $(appstore_package_name) | openssl base64; \
	else \
		echo "No key in $(cert_dir): the package is not signed."; \
	fi
