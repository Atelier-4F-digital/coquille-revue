#!/usr/bin/env bash
# Tests of claude-plugin/scripts/coquille-revue-cli, the only way for the apply-review skill to reach WP-CLI: an accepted
# command reaches WP-CLI word for word, with the site address first and the strict mode on; a refused one exits with
# code 2 and never reaches it. WP-CLI is replaced by tests/claude-plugin/fake-wp, which prints what it receives.
#
#   bash tests/claude-plugin/test-cli.sh
#
# The bash that runs this file runs the script too: on macOS, /bin/bash tests/claude-plugin/test-cli.sh checks bash 3.2.

here=$(cd "$(dirname "$0")" && pwd)
cli="$here/../../claude-plugin/scripts/coquille-revue-cli"
fake="$here/fake-wp"
site=http://example.test/site/
pass=0
fail=0

unset COQUILLE_REVUE_URL
export COQUILLE_REVUE_WP="\"$BASH\" \"$fake\""

report() {
  if [ "$1" = ok ]; then
    pass=$((pass + 1))
  else
    fail=$((fail + 1))
    printf 'FAIL: %s\n%s\n\n' "$2" "$3"
  fi
}

# accepted <name> <words expected by WP-CLI>... -- <arguments of the script>...
accepted() {
  local name=$1 expected=() want got code
  shift
  while [ "$1" != -- ]; do expected+=("$1"); shift; done
  shift
  want=$(printf 'STRICT=1\n'; printf '[%s]\n' "${expected[@]}")
  got=$("$BASH" "$cli" "$@" 2>&1)
  code=$?
  if [ "$code" -eq 0 ] && [ "$got" = "$want" ]; then
    report ok "$name"
  else
    report fail "$name" "exit code $code, expected 0
--- expected
$want
--- received
$got"
  fi
}

# refused <name> <part of the message> <arguments of the script>...
refused() {
  local name=$1 message=$2 got code
  shift 2
  got=$("$BASH" "$cli" "$@" 2>&1)
  code=$?
  case $got in
    *STRICT=*) report fail "$name" "WP-CLI was run: $got"; return ;;
  esac
  case $got in
    *"refused, nothing was run: "*"$message"*)
      if [ "$code" -eq 2 ]; then report ok "$name"; else report fail "$name" "exit code $code, expected 2: $got"; fi ;;
    *) report fail "$name" "exit code $code, message: $got (expected: $message)" ;;
  esac
}

w=(--url=$site coquille-revue)

echo "Accepted commands"
accepted 'status' "${w[@]}" status -- status --url=$site
COQUILLE_REVUE_URL=4f-studio.local/demo2/ accepted 'status with COQUILLE_REVUE_URL' --url=4f-studio.local/demo2/ coquille-revue status -- status
COQUILLE_REVUE_URL=http://other.test/ accepted '--url wins over COQUILLE_REVUE_URL' "${w[@]}" status -- status --url=$site
accepted 'list, every option' "${w[@]}" list --status=pending --limit=50 --page=2 -- list --url=$site --status=pending --limit=50 --page=2
accepted 'list, address given last, put first' "${w[@]}" list --status=in_progress -- list --status=in_progress --url=$site
accepted 'locate' "${w[@]}" locate 12 -- locate 12 --url=$site
accepted 'preview is apply --dry-run' "${w[@]}" apply 12 --type=post --ref=34 --dry-run -- preview 12 --type=post --ref=34 --url=$site
accepted 'preview, field, form and all' "${w[@]}" apply 12 --type=post --ref=34 --field=post_title --form=straight_quotes --all --dry-run -- preview 12 --type=post --ref=34 --field=post_title --form=straight_quotes --all --url=$site
accepted 'preview, one occurrence' "${w[@]}" apply 7 --type=post --ref=34 --occurrence=3 --dry-run -- preview 7 --type=post --ref=34 --occurrence=3 --url=$site
accepted 'preview, option' "${w[@]}" apply 7 --type=option --ref=widget_text --dry-run -- preview 7 --type=option --ref=widget_text --url=$site
accepted 'preview, option of a theme' "${w[@]}" apply 7 --type=option --ref=theme_mods_twenty-twenty-five --dry-run -- preview 7 --type=option --ref=theme_mods_twenty-twenty-five --url=$site
accepted 'preview, custom field' "${w[@]}" apply 7 --type=postmeta --ref=34 --field=_hero_title --dry-run -- preview 7 --type=postmeta --ref=34 --field=_hero_title --url=$site
accepted 'preview, term' "${w[@]}" apply 7 --type=term --ref=5 --field=description --dry-run -- preview 7 --type=term --ref=5 --field=description --url=$site
accepted 'preview, approved text and alerts reviewed' "${w[@]}" apply 8 --type=post --ref=34 --text-file=.coquille-revue/replacement-8.txt --alerts-reviewed --dry-run -- preview 8 --type=post --ref=34 --text-file=.coquille-revue/replacement-8.txt --alerts-reviewed --url=$site
accepted 'apply with the fingerprint' "${w[@]}" apply 12 --type=post --ref=34 --expect=0123456789abcdef -- apply 12 --type=post --ref=34 --expect=0123456789abcdef --url=$site
accepted 'apply one occurrence' "${w[@]}" apply 12 --type=post --ref=34 --occurrence=2 --expect=fedcba9876543210 -- apply 12 --type=post --ref=34 --occurrence=2 --expect=fedcba9876543210 --url=$site
accepted 'set-status applied' "${w[@]}" status 12 applied -- set-status 12 applied --url=$site
accepted 'set-status rejected' "${w[@]}" status 12 rejected -- set-status 12 rejected --url=$site
accepted 'address https without path' --url=https://example.com coquille-revue status -- status --url=https://example.com
accepted 'address with a port' --url=http://localhost:8080/ coquille-revue status -- status --url=http://localhost:8080/
accepted 'address without scheme' --url=4f-studio.local/demo2/ coquille-revue status -- status --url=4f-studio.local/demo2/
COQUILLE_REVUE_WP="\"$BASH\" \"$fake\" --path=\"C:/Local Sites/my site/app/public\" -d 'a b' --ssh=deploy@server.test/var/www/site" \
  accepted 'COQUILLE_REVUE_WP with quotes and spaces' '--path=C:/Local Sites/my site/app/public' -d 'a b' --ssh=deploy@server.test/var/www/site "${w[@]}" status -- status --url=$site
COQUILLE_REVUE_WP="\"$BASH\" \"$fake\" --path=C:/My\\ Site \"say \\\"hi\\\"\"" \
  accepted 'COQUILLE_REVUE_WP with backslashes' '--path=C:/My Site' 'say "hi"' "${w[@]}" status -- status --url=$site

got=$("$BASH" "$cli" help 2>&1)
case $got in
  Usage:*preview*) report ok 'help' ;;
  *) report fail 'help' "$got" ;;
esac

if [ -x "$cli" ]; then
  got=$("$cli" status --url=$site 2>&1)
  case $got in
    STRICT=1*'[status]') report ok 'run by its own first line (#!)' ;;
    *) report fail 'run by its own first line (#!)' "$got" ;;
  esac
else
  report fail 'run by its own first line (#!)' "not executable: git update-index --chmod=+x claude-plugin/scripts/coquille-revue-cli"
fi

bin=$(mktemp -d)
cp "$fake" "$bin/wp"
chmod +x "$bin/wp"
got=$(env -u COQUILLE_REVUE_WP PATH="$bin:$PATH" "$BASH" "$cli" locate 3 --url=$site 2>&1)
case $got in
  STRICT=1*'[locate]'*'[3]') report ok 'without COQUILLE_REVUE_WP, wp from the PATH' ;;
  *) report fail 'without COQUILLE_REVUE_WP, wp from the PATH' "$got" ;;
esac
rm "$bin/wp"
rmdir "$bin"

echo "Refused commands"
refused 'status with a number and a status' 'takes no number' status --url=$site 12 applied
refused 'status with a number' 'takes no number' status 12 --url=$site
refused '--exec' '--exec is not accepted' list --url=$site --exec=phpinfo
refused '--exec with a command' 'character that is not accepted' list --url=$site '--exec=echo EXEC RAN'
refused '--exec after locate' 'character that is not accepted' locate 12 --url=$site --exec=phpinfo\(\)\;
refused '--require' '--require is not accepted' locate 12 --url=$site --require=x.php
refused '--ssh' '--ssh is not accepted' list --url=$site --ssh=attacker.test/var/www
refused '--ssh with a user' 'character that is not accepted' list --url=$site --ssh=evil@attacker.test
refused '--http' '--http is not accepted' list --url=$site --http=https://attacker.test
refused '--path' '--path is not accepted' list --url=$site --path=/var/www/other
refused '--skip-plugins' '--skip-plugins is not accepted' locate 12 --url=$site --skip-plugins
refused '--skip-themes' '--skip-themes is not accepted' locate 12 --url=$site --skip-themes
refused '--user' '--user is not accepted' list --url=$site --user=admin
refused '--prompt' '--prompt is not accepted' list --url=$site --prompt
refused '--context' '--context is not accepted' list --url=$site --context=admin
refused '--format' '--format is not accepted' list --url=$site --format=csv
refused '--status for apply' '--status is not accepted by apply' apply 12 --type=post --ref=3 --status=pending --url=$site
for other in eval eval-file plugin db shell cli coquille-revue @production --url=$site; do
  refused "command $other" 'unknown command' "$other" status
done
refused 'no site address' 'no site address' status
COQUILLE_REVUE_URL='http://example.test/ --exec=x' refused 'COQUILLE_REVUE_URL with an option' 'COQUILLE_REVUE_URL must be a site address' status
for bad in -x ftp://example.test javascript:alert http://example.test/site/a:b http://example.test:123456/ http://.example.test/ ''; do
  refused "address $bad" '--url must be a site address' status "--url=$bad"
done
for bad in 'javascript:alert(1)' 'http://a b' http://user@attacker.test 'http://example.test/?p=1' 'http://example.test/$(id)' "$(printf 'ex\320\260mple.test')" http://example.test/site/%2e%2e; do
  refused "address $bad" 'character that is not accepted' status "--url=$bad"
done
refused 'locate without number' 'single annotation number' locate --url=$site
refused 'locate with two numbers' 'single annotation number' locate 12 13 --url=$site
for bad in abc 0 -1 012 1.5 99999999999; do
  refused "annotation number $bad" 'annotation number must be' locate "$bad" --url=$site
done
for bad in "$(printf '\357\274\221\357\274\222')" '12 '; do
  refused "annotation number $bad" 'character that is not accepted' locate "$bad" --url=$site
done
refused 'preview without --type' 'needs --type' preview 12 --ref=3 --url=$site
refused 'preview without --ref' 'needs --ref' preview 12 --type=post --url=$site
refused 'apply without --type' 'needs --type' apply 12 --ref=3 --url=$site
refused 'unknown type' '--type must be' preview 12 --type=user --ref=1 --url=$site
refused 'post given by name' '--ref of a post must be its number' preview 12 --type=post --ref=about --url=$site
refused 'option name with a colon' '--ref of an option must be its name' preview 12 --type=option --ref=blogname:id --url=$site
refused 'option name with a semicolon' 'character that is not accepted' preview 12 --type=option --ref='blogname;id' --url=$site
refused 'field of an option' '--field is not used with --type=option' preview 12 --type=option --ref=blogname --field=x --url=$site
refused 'field outside the post fields' '--field of a post is' preview 12 --type=post --ref=3 --field=post_author --url=$site
refused 'custom field without its key' 'needs --field' preview 12 --type=postmeta --ref=3 --url=$site
refused 'meta key with a slash' '--field of a custom field must be its meta key' preview 12 --type=postmeta --ref=3 --field=a/b --url=$site
refused 'meta key with a space' 'character that is not accepted' preview 12 --type=postmeta --ref=3 '--field=a b' --url=$site
refused 'apply --dry-run' 'the dry run is coquille-revue-cli preview' apply 12 --type=post --ref=3 --dry-run --url=$site
refused 'preview --expect' '--expect is not accepted by preview' preview 12 --type=post --ref=3 --expect=0123456789abcdef --url=$site
for bad in XYZ 0123456789ABCDEF 0123456789abcde 0123456789abcdef0 ''; do
  refused "fingerprint '$bad'" '--expect' apply 12 --type=post --ref=3 "--expect=$bad" --url=$site
done
refused '--all with --occurrence' 'cannot be used together' preview 12 --type=post --ref=3 --all --occurrence=2 --url=$site
refused '--all with a value' '--all takes no value' preview 12 --type=post --ref=3 --all=1 --url=$site
refused '--alerts-reviewed with a value' '--alerts-reviewed takes no value' preview 12 --type=post --ref=3 --alerts-reviewed=yes --url=$site
for bad in --limit=0 --limit=abc --limit=1000000 --page=-1 --page=; do
  refused "count $bad" 'whole number' list --url=$site "$bad"
done
refused '--occurrence=0' 'whole number' preview 12 --type=post --ref=3 --occurrence=0 --url=$site
refused 'list of applied annotations' '--status must be pending or in_progress' list --url=$site --status=applied
refused 'option and value apart' '--status needs a value' list --url=$site --status pending
refused 'address given twice' '--url given twice' status --url=$site --url=http://attacker.test/
refused 'type given twice' '--type given twice' preview 12 --type=post --type=option --ref=3 --url=$site
for bad in ../secret.txt .coquille-revue/../x.txt /etc/passwd .coquille-revue/a.php .env .coquille-revue/sub/a.txt .coquille-revue/.txt; do
  refused "text file $bad" '--text-file must be' preview 12 --type=post --ref=3 "--text-file=$bad" --url=$site
done
refused 'set-status pending' 'applied or rejected' set-status 12 pending --url=$site
refused 'set-status without status' 'number and a status' set-status 12 --url=$site
refused 'set-status with a third word' 'number and a status' set-status 12 applied now --url=$site
refused 'set-status by name' 'annotation number must be' set-status abc applied --url=$site
refused 'new line in a number' 'control character' locate "$(printf '12\nstatus')" --url=$site
refused 'new line in the address' 'control character' status "--url=$site"$'\n'x
refused 'escape character' 'control character' list --url=$site "--status=$(printf '\033')pending"
refused 'tab' 'control character' locate "$(printf '12\t')" --url=$site
refused 'double dash' 'an argument is not accepted' list -- --url=$site
refused 'too many arguments' 'too many arguments' preview 1 2 3 4 5 6 7 8 9 10 11 12 13 14 15 16 17
refused 'argument too long' 'longer than 300' list "--url=http://example.test/$(printf '%0300d' 0)"
echo "Refused: an option name that holds a space or a shell character"
refused 'two option names, then a command' 'character that is not accepted' list --url=$site '--status --limit=1; $(echo X)'
refused 'flag and option, then backquotes' 'character that is not accepted' preview 12 --type=post --ref=3 '--all --occurrence=1 `id`' --url=$site
refused 'address and status in one word' 'character that is not accepted' list --url=$site '--url --status=x'
refused 'address and status, no other address' 'character that is not accepted' list '--url --status=pending'
refused 'type and ref in one word' 'character that is not accepted' preview 12 '--type --ref=3' --ref=3 --type=post --url=$site
refused 'limit and page, then a pipe' 'character that is not accepted' list --url=$site '--limit --page=1|id'
refused 'field and form, then an ampersand' 'character that is not accepted' preview 12 --type=post --ref=3 '--field --form=exact&id' --url=$site
refused 'occurrence and text file, then a redirection' 'character that is not accepted' preview 12 --type=post --ref=3 '--occurrence --text-file=a>b' --url=$site
refused 'two flags in one word' 'character that is not accepted' preview 12 --type=post --ref=3 '--all --alerts-reviewed' --url=$site
refused 'apply, expect and all in one word' 'character that is not accepted' apply 12 --type=post --ref=3 '--expect --all' --url=$site
refused 'option name with a tab' 'control character' list --url=$site "--status$(printf '\t')--limit=1"
refused 'option name with a new line' 'control character' list --url=$site "--status"$'\n'"--limit=1"
refused 'option name with a no-break space' 'character that is not accepted' list --url=$site "--status$(printf '\302\240')--limit=1"
refused 'option name with a semicolon' 'character that is not accepted' list --url=$site '--limit;id=1'
refused 'option name with a dollar' 'character that is not accepted' list --url=$site '--limit$IFS=1'
for bad in "--status=pending'" '--status="pending"' '--limit=1\' '--limit=(1)' '--page=1;' '--limit=1$' "--status=pending\`" '--limit=<1'; do
  refused "shell character in $bad" 'character that is not accepted' list --url=$site "$bad"
done
refused 'word with a space in a number' 'character that is not accepted' locate '12 --exec=x' --url=$site
refused 'status word with a space' 'character that is not accepted' set-status 12 'applied --ssh=x' --url=$site
refused 'invalid UTF-8 byte' 'character that is not accepted' list --url=$site "--status=pending$(printf '\377')"

for bad in "\"$BASH\" \"$fake\"; echo pwned" "\"$BASH\" \"$fake\" \$(id)" "\"$BASH\" \"$fake\" \`id\`" "\"$BASH\" \"$fake\" | tee x" "\"$BASH\" \"$fake\" && echo pwned" "\"$BASH\" \"$fake\" \"\$HOME\"" "\"$BASH\" \"$fake" "\"$BASH\" \"$fake\" > out"; do
  COQUILLE_REVUE_WP=$bad refused "COQUILLE_REVUE_WP $bad" 'COQUILLE_REVUE_WP must only hold' status --url=$site
done

echo "$pass passed, $fail failed"
[ "$fail" -eq 0 ]
