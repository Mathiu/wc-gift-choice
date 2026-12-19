#!/usr/bin/env python3
"""Compile a GNU gettext .po file into a binary .mo file (no external deps)."""
import struct
import sys
from pathlib import Path


def parse_po(text):
    entries = {}
    msgid = None
    msgstr = None
    state = None

    def unquote(line):
        line = line.strip()
        assert line.startswith('"') and line.endswith('"'), line
        body = line[1:-1]
        # Unescape the escapes gettext uses, without touching UTF-8 characters.
        return (body.replace('\\\\', '\x00')
                    .replace('\\n', '\n')
                    .replace('\\t', '\t')
                    .replace('\\"', '"')
                    .replace('\x00', '\\'))

    for raw in text.splitlines():
        line = raw.strip()
        if not line or line.startswith('#'):
            continue
        if line.startswith('msgid '):
            if msgid is not None:
                entries[msgid] = msgstr or ''
            msgid, msgstr, state = '', '', 'id'
            line = line[6:]
        elif line.startswith('msgstr '):
            state = 'str'
            line = line[7:]
        if state in ('id', 'str'):
            target = msgid if state == 'id' else msgstr
            target += unquote(line)
            if state == 'id':
                msgid = target
            else:
                msgstr = target
    if msgid is not None:
        entries[msgid] = msgstr or ''
    return entries


def build_mo(entries):
    keys = sorted(entries)
    offsets = []
    ids = b''
    strs = b''
    for key in keys:
        value = entries[key]
        kb, vb = key.encode('utf-8'), value.encode('utf-8')
        offsets.append((len(ids), len(kb), len(strs), len(vb)))
        ids += kb + b'\x00'
        strs += vb + b'\x00'

    keystart = 7 * 4 + 16 * len(keys)
    valuestart = keystart + len(ids)
    koffsets = []
    voffsets = []
    for koff, klen, voff, vlen in offsets:
        koffsets += [klen, keystart + koff]
        voffsets += [vlen, valuestart + voff]

    output = struct.pack('<7I', 0x950412de, 0, len(keys), 7 * 4,
                         7 * 4 + len(keys) * 8, 0, 0)
    output += b''.join(struct.pack('<i', v) for v in koffsets + voffsets)
    output += ids + strs
    return output


def main():
    po_path = Path(sys.argv[1])
    mo_path = po_path.with_suffix('.mo')
    entries = parse_po(po_path.read_text(encoding='utf-8'))
    mo_path.write_bytes(build_mo(entries))
    print(f'Wrote {mo_path} with {len(entries)} entries')


if __name__ == '__main__':
    main()
