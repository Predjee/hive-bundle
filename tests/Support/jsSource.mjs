// Reads admin JavaScript without a parser: strings, template literals, comments and regular expressions are blanked
// with spaces, so offsets and line numbers stay those of the source and braces inside them never count.

const REGEX_AFTER = /(?:^|[(,=:[!&|?{};+\-*%<>~^]|\b(?:return|typeof|case|do|else|in|of|void|yield|await))\s*$/;
const KEYWORDS = new Set(['if', 'for', 'while', 'switch', 'catch', 'with', 'function']);
const METHOD_BEFORE = /(?:^|[{};,]|\b(?:static|async|get|set))\s*$/;
const ARROW_NAME = /(\w+)\s*[=:]\s*(?:\w+\()?\s*(?:async\s*)?(?:\w+|\((?:[^()]|\([^()]*\))*\))\s*=>\s*$/;

// One pass over the source. Template literals nest through ${…}: each open expression keeps its own brace depth, so
// the } that closes it is told apart from one inside it.
class Blanker {
  constructor(source) {
    this.source = source;
    this.out = source.split('');
    this.templates = [];
    this.expressions = [];
    this.at = 0;
  }

  run() {
    while (this.at < this.source.length) {
      this.at = this.step(this.source[this.at]);
    }

    return { code: this.out.join(''), templates: this.templates };
  }

  step(c) {
    const next = this.source[this.at + 1];
    if (c === '/' && next === '/') {
      return this.blankUntil(this.indexOr('\n', this.at));
    }
    if (c === '/' && next === '*') {
      return this.blankUntil(this.indexOr('*/', this.at + 2) + 2);
    }
    if (c === '/' && REGEX_AFTER.test(this.out.slice(Math.max(0, this.at - 20), this.at).join(''))) {
      return this.skipRegex();
    }
    if (c === '"' || c === "'") {
      return this.skipString(c);
    }
    if (c === '`') {
      return this.template(this.at + 1, this.at + 1);
    }

    return this.brace(c);
  }

  brace(c) {
    const depth = this.expressions.length - 1;
    if (depth >= 0 && c === '}' && this.expressions[depth] === 0) {
      this.expressions.pop();

      return this.template(this.at + 1, null);
    }
    if (depth >= 0 && (c === '{' || c === '}')) {
      this.expressions[depth] += c === '{' ? 1 : -1;
    }

    return this.at + 1;
  }

  // Blanks template text up to its end or the next ${, and records the whole literal once it closes.
  template(from, start) {
    if (start !== null) {
      this.templateStart = start;
    }
    let j = from;
    while (j < this.source.length && this.source[j] !== '`' && !(this.source[j] === '$' && this.source[j + 1] === '{')) {
      j += this.source[j] === '\\' ? 2 : 1;
    }
    this.blank(from, j);
    if (this.source[j] === '`') {
      this.templates.push(this.source.slice(this.templateStart, j));

      return j + 1;
    }
    this.expressions.push(0);

    return j + 2;
  }

  skipString(quote) {
    let j = this.at + 1;
    while (j < this.source.length && this.source[j] !== quote) {
      j += this.source[j] === '\\' ? 2 : 1;
    }
    this.blank(this.at + 1, j);

    return j + 1;
  }

  skipRegex() {
    let j = this.at + 1;
    let inClass = false;
    while (j < this.source.length && (inClass || this.source[j] !== '/')) {
      inClass = this.source[j] === '[' || (inClass && this.source[j] !== ']');
      j += this.source[j] === '\\' ? 2 : 1;
    }
    this.blank(this.at + 1, j);

    return j + 1;
  }

  blankUntil(end) {
    this.blank(this.at, end);

    return end;
  }

  indexOr(text, from) {
    const index = this.source.indexOf(text, from);

    return index === -1 ? this.source.length : index;
  }

  blank(from, to) {
    for (let i = from; i < to; i++) {
      if (this.out[i] !== '\n') {
        this.out[i] = ' ';
      }
    }
  }
}

export const blank = (source) => new Blanker(source).run();

const lineAt = (code, offset) => code.slice(0, offset).split('\n').length;

function matchingOpenParen(code, close) {
  let depth = 0;
  for (let i = close; i >= 0; i--) {
    depth += code[i] === ')' ? 1 : code[i] === '(' ? -1 : 0;
    if (depth === 0) {
      return i;
    }
  }

  return -1;
}

// The function a `{` opens, or null when it opens a block or an object.
function functionAt(code, brace) {
  const before = code.slice(Math.max(0, brace - 400), brace).trimEnd();
  if (before.endsWith('=>')) {
    return { name: ARROW_NAME.exec(before)?.[1] ?? null };
  }
  if (!before.endsWith(')')) {
    return null;
  }
  const open = matchingOpenParen(code, code.slice(0, brace).trimEnd().length - 1);
  const head = code.slice(Math.max(0, open - 200), open);
  const declared = /\bfunction\s*\*?\s*(\w*)\s*$/.exec(head);
  if (declared) {
    return { name: declared[1] || /(\w+)\s*[=:]\s*(?:async\s+)?function\s*\*?\s*$/.exec(head)?.[1] || null };
  }
  const word = /(\w+)\s*$/.exec(head);
  if (word === null || KEYWORDS.has(word[1])) {
    return null;
  }

  return METHOD_BEFORE.test(head.slice(0, word.index)) ? { name: word[1] } : null;
}

// Where an arrow's expression body ends: the first , ; or unmatched closer at its own depth.
function expressionEnd(code, from) {
  let depth = 0;
  for (let i = from; i < code.length; i++) {
    const c = code[i];
    if ('([{'.includes(c)) {
      depth++;
    } else if (')]}'.includes(c) && --depth < 0) {
      return i - 1;
    } else if (depth === 0 && (c === ',' || c === ';')) {
      return i - 1;
    }
  }

  return code.length - 1;
}

function record(sizes, path, lines) {
  let key = path;
  for (let n = 2; key in sizes; n++) {
    key = `${path} #${n}`;
  }
  sizes[key] = lines;
}

// Every function with its lines, keyed by its name inside the names of the functions around it.
export function functionSizes(source) {
  const { code } = blank(source);
  const open = [];
  const sizes = {};
  const pathOf = (name) => [...open.filter(Boolean).map((outer) => outer.name ?? '(anonymous)'), name ?? '(anonymous)'].join(' > ');
  for (let i = 0; i < code.length; i++) {
    if (code[i] === '=' && code[i + 1] === '>' && !/^\s*\{/.test(code.slice(i + 2, i + 200))) {
      const start = i + 2 + (code.slice(i + 2).length - code.slice(i + 2).trimStart().length);
      const name = ARROW_NAME.exec(code.slice(Math.max(0, i - 400), i + 2))?.[1] ?? null;
      record(sizes, pathOf(name), lineAt(code, expressionEnd(code, start)) - lineAt(code, i) + 1);
    } else if (code[i] === '{') {
      const fn = functionAt(code, i);
      open.push(fn === null ? null : { ...fn, line: lineAt(code, i) });
    } else if (code[i] === '}') {
      const fn = open.pop();
      if (fn) {
        record(sizes, pathOf(fn.name), lineAt(code, i) - fn.line + 1);
      }
    }
  }

  return sizes;
}

export const moduleLines = (source) => source.replace(/\n$/, '').split('\n').length;
