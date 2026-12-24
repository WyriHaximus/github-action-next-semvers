# Next SemVers

GitHub Action that outputs the next major, minor, and patch version for a given semantic version.

The action runs from a prebuilt image on `ghcr.io` for `linux/amd64` and `linux/arm64`, so it works on both x86 and
ARM runners without building an image at the start of every job.

![Example output showing this action in action](images/output.png)

## Options

This action supports the following options.

### version

The version we want to have the next versions for.

* *Required*: `Yes`
* *Type*: `string`
* *Example*: `v1.2.3`, `1.2.3`, or `component/v1.2.3` (see [Monorepo tags](#monorepo-tags))

### strict

Strict version validation. When turned off, the action appends `.0` to the version until it has three parts.

* *Required*: `No`
* *Type*: `string`
* *Example*: `true` or `false`

## Output

This action has 6 slightly different outputs: a new major, minor, and patch version, and a variant of those prefixed
with a `v`. For example when you input `1.2.3` it will give you the following outputs:

* `major`: `2.0.0`
* `minor`: `1.3.0`
* `patch`: `1.2.4`
* `v_major`: `v2.0.0`
* `v_minor`: `v1.3.0`
* `v_patch`: `v1.2.4`

If your input is a pre-release, for example `1.2.3-alpha`, `patch` becomes the version without the pre-release part, while `major` and `minor` work as usual:

* `major`: `2.0.0`
* `minor`: `1.3.0`
* `patch`: `1.2.3`
* `v_major`: `v2.0.0`
* `v_minor`: `v1.3.0`
* `v_patch`: `v1.2.3`

### Monorepo tags

If your tags start with a path, like `component/v1.2.3`, the action uses everything after the last `/` as the version.
The part before it goes into an extra output, so you can put it back in front of the next version:

* `prefix`: `component/`

For other versions `prefix` is empty. It can contain letters, digits, `.`, `_`, `-`, `+`, `@`, and `/`. The action fails
on any other character. For example, to get the next minor tag of a component:

```yaml
- uses: actions/checkout@v7
  with:
    fetch-depth: 0 # get-previous-tag needs the tags
- name: 'Get previous tag'
  id: previoustag
  uses: "WyriHaximus/github-action-get-previous-tag@v2"
  with:
    pattern: 'component/v[0-9]*.[0-9]*.[0-9]*'
- name: 'Get next versions'
  id: semvers
  uses: "WyriHaximus/github-action-next-semvers@v1"
  with:
    version: ${{ steps.previoustag.outputs.tag }}
- name: 'Show the next tag, for example component/v1.3.0'
  run: echo "${NEXT_TAG}"
  env:
    NEXT_TAG: ${{ steps.semvers.outputs.prefix }}${{ steps.semvers.outputs.v_minor }}
```

## Example

The following example works together with the [`WyriHaximus/github-action-get-previous-tag`](https://github.com/marketplace/actions/get-latest-tag)
and [`WyriHaximus/github-action-create-milestone`](https://github.com/marketplace/actions/create-milestone) actions.
Where it uses the output from that action to supply a set of versions for the next action, which creates a new
milestone. (This snippet comes from the automatic code generation of [`wyrihaximus/fake-php-version`](https://github.com/wyrihaximus/php-fake-php-version/).)

```yaml
name: Generate
jobs:
  generate:
    steps:
      - uses: actions/checkout@v1
      - name: 'Get Previous tag'
        id: previoustag
        uses: "WyriHaximus/github-action-get-previous-tag@v1"
        env:
          GITHUB_TOKEN: "${{ secrets.GITHUB_TOKEN }}"
      - name: 'Get next minor version'
        id: semvers
        uses: "WyriHaximus/github-action-next-semvers@v1"
        with:
          version: ${{ steps.previoustag.outputs.tag }}
      - name: 'Create new milestone'
        id: createmilestone
        uses: "WyriHaximus/github-action-create-milestone@v1"
        with:
          title: ${{ steps.semvers.outputs.patch }}
        env:
          GITHUB_TOKEN: "${{ secrets.GITHUB_TOKEN }}"
```

## License

Copyright 2026 [Cees-Jan Kiewiet](http://wyrihaximus.net/)

<!-- vale proselint.CurlyQuotes = NO -->
<!-- vale write-good = NO -->
Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

<!-- vale neighbor.AllCapsProse = NO -->
THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
<!-- vale neighbor.AllCapsProse = yes -->
<!-- vale write-good = yes -->
<!-- vale proselint.CurlyQuotes = yes -->
