"""python3 audit/build.py : checks the 800 points and writes page/audit.json for page/index.html."""
import collections, json, os
os.chdir(os.path.dirname(os.path.abspath(__file__)))
cats, rows = [], []
for i in range(1, 5):
    for n, line in enumerate(open(f'{i}.txt', encoding='utf-8'), 1):
        line = line.rstrip('\n')
        if line.startswith('# '): cats.append(line[2:])
        elif line:
            f = line.split('|')
            assert len(f) == 8 and all(f) and f[4] in 'CHML' and f[5] in 'SML' and f[6] in 'HML' and f[7] in 'DKRO', (i, n, line)
            rows.append([len(rows) + 1, len(cats), *f])
assert len(cats) == 20 and len(rows) == 800
assert set(collections.Counter(r[1] for r in rows).values()) == {40}
for col, what in (3, 'weakness'), (5, 'improvement'):
    twice = [t for t, n in collections.Counter(r[col] for r in rows).items() if n > 1]
    assert not twice, (what, twice)
with open('page/audit.json', 'w', encoding='utf-8') as f:
    f.write('[\n' + ',\n'.join(json.dumps(r, ensure_ascii=False) for r in rows) + '\n]\n')
print(collections.Counter(r[9] for r in rows), collections.Counter(r[6] for r in rows))
for n, c in enumerate(cats, 1): print(n, c, sum(r[1] == n and r[9] in 'DK' for r in rows))
