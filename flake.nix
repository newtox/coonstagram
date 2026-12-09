{
  description = "Coonstagram – Laravel Dev Environment";

  inputs = {
    nixpkgs.url = "github:NixOS/nixpkgs/nixos-unstable";
    flake-utils.url = "github:numtide/flake-utils";
  };

  outputs = { self, nixpkgs, flake-utils }:
    flake-utils.lib.eachDefaultSystem (system:
      let
        pkgs = import nixpkgs { inherit system; };

        php = pkgs.php85.withExtensions ({ enabled, all }: pkgs.lib.unique (enabled ++ (with all; [
          pdo_sqlite
          sqlite3
          mbstring
          zip
          bcmath
          intl
          fileinfo
          gd
        ])));
      in
      {
        devShells.default = pkgs.mkShell {
          buildInputs = [
            php
            php.packages.composer
            pkgs.nodejs_24
            pkgs.sqlite
          ];

          shellHook = ''
            echo "🦝 Coonstagram Dev-Shell aktiv"
            echo "PHP: $(php --version | head -n1)"
            echo "Node: $(node --version)"
            echo "Composer: $(composer --version)"
          '';
        };
      });
}