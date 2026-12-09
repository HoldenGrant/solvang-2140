// Rebuild solvang-2140/assets/css/app.css from tools/tailwind/input.css using the prototype's
// local @tailwindcss packages (dev machine only; the server never builds anything).
// Usage (from the theme folder): node tools/tailwind/build-with-node.cjs . assets/css/app.css
// Needs the React prototype's node_modules (mountain-cabin/node_modules). Without them, use
// the standalone binary described in README.md.
const path = require('path');
const fs = require('fs');
const req = require('module').createRequire(path.resolve(__dirname, '../../../../package.json'));
const { compile, optimize } = req('@tailwindcss/node');
const { Scanner } = req('@tailwindcss/oxide');

(async () => {
  const theme = path.resolve(process.argv[2]);
  const out = process.argv[3];
  const inputPath = path.join(theme, 'tools/tailwind/input.css');
  const css = fs.readFileSync(inputPath, 'utf8');
  const compiler = await compile(css, { base: path.dirname(inputPath), onDependency: () => {} });
  const sources = compiler.sources.map((s) => ({ base: s.base, pattern: s.pattern, negated: s.negated }));
  const scanner = new Scanner({ sources });
  const candidates = scanner.scan();
  const built = compiler.build(candidates);
  const result = optimize(built, { minify: true });
  fs.writeFileSync(out, typeof result === 'string' ? result : result.code);
  console.log('sources:', sources.length, 'candidates:', candidates.length, 'bytes:', fs.statSync(out).size);
})().catch((e) => { console.error(e); process.exit(1); });
