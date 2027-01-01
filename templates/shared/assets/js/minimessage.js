/*
 * MiniMessage preview for runnable article examples.
 *
 * parse(text) turns program output into styled segments. It never produces HTML:
 * the caller builds DOM nodes with textContent, so the output cannot inject markup.
 * Supported: named and hex colours, color/c tags, decorations with negation,
 * reset, newline/br, gradient, rainbow, hover (tooltip text), click and insertion
 * (shown, not followed), key/lang (key name). Unknown tags stay literal, like
 * MiniMessage with non-strict parsing. A backslash escapes "<".
 */
(root => {
  'use strict';
  const COLORS = {
    black: '#000000', dark_blue: '#0000aa', dark_green: '#00aa00', dark_aqua: '#00aaaa',
    dark_red: '#aa0000', dark_purple: '#aa00aa', gold: '#ffaa00', gray: '#aaaaaa', grey: '#aaaaaa',
    dark_gray: '#555555', dark_grey: '#555555', blue: '#5555ff', green: '#55ff55', aqua: '#55ffff',
    red: '#ff5555', light_purple: '#ff55ff', yellow: '#ffff55', white: '#ffffff'
  };
  const DECORATIONS = {
    bold: 'bold', b: 'bold', italic: 'italic', i: 'italic', em: 'italic',
    underlined: 'underlined', u: 'underlined', strikethrough: 'strikethrough', st: 'strikethrough',
    obfuscated: 'obfuscated', obf: 'obfuscated'
  };
  const ALIASES = { colour: 'color', c: 'color', insertion: 'insert', translatable: 'lang', tr: 'lang' };
  const MAX_INPUT = 20000, MAX_TAGS = 2000;

  const hex = value => {
    const text = String(value || '').toLowerCase();
    if (COLORS[text]) return COLORS[text];
    return /^#[0-9a-f]{6}$/.test(text) ? text : (/^#[0-9a-f]{3}$/.test(text)
      ? '#' + text.slice(1).split('').map(c => c + c).join('') : null);
  };
  const mix = (a, b, t) => {
    const channel = shift => Math.round(((parseInt(a.slice(1), 16) >> shift) & 255) * (1 - t)
      + ((parseInt(b.slice(1), 16) >> shift) & 255) * t);
    return '#' + [16, 8, 0].map(shift => channel(shift).toString(16).padStart(2, '0')).join('');
  };
  const hsl = hue => {
    const f = n => {
      const k = (n + hue * 12) % 12;
      return Math.round(255 * (0.5 - 0.5 * Math.max(-1, Math.min(k - 3, 9 - k, 1))));
    };
    return '#' + [0, 8, 4].map(n => f(n).toString(16).padStart(2, '0')).join('');
  };

  // Splits "name:arg:'quoted:arg'" respecting single and double quotes.
  const splitTag = body => {
    const parts = [];
    let current = '', quote = null;
    for (let i = 0; i < body.length; i++) {
      const ch = body[i];
      if (quote) {
        if (ch === '\\' && body[i + 1] === quote) { current += quote; i++; continue; }
        if (ch === quote) { quote = null; continue; }
        current += ch;
      } else if (ch === '"' || ch === "'") {
        quote = ch;
      } else if (ch === ':') {
        parts.push(current); current = '';
      } else {
        current += ch;
      }
    }
    if (quote) return null;
    parts.push(current);
    return parts;
  };

  // Returns {type, key, args, negate} for a recognised tag, otherwise null.
  const recognise = (body, closing) => {
    const parts = splitTag(body);
    if (!parts || parts[0] === '') return null;
    let name = parts[0].toLowerCase();
    let negate = false;
    if (!closing && name.startsWith('!')) { negate = true; name = name.slice(1); }
    name = ALIASES[name] || name;
    const args = parts.slice(1);
    if (COLORS[name] || /^#[0-9a-f]{3}([0-9a-f]{3})?$/.test(name)) {
      return { type: 'color', key: name, color: hex(name) };
    }
    if (name === 'color') {
      if (closing) return { type: 'color', key: 'color' };
      const color = hex(args[0]);
      return color ? { type: 'color', key: 'color', color } : null;
    }
    if (DECORATIONS[name]) {
      const decoration = DECORATIONS[name];
      return { type: 'decoration', key: decoration, decoration, value: !(negate || args[0] === 'false') };
    }
    if (negate) return null;
    if (name === 'reset' || name === 'newline' || name === 'br') return { type: name === 'reset' ? 'reset' : 'newline', key: name };
    if (name === 'gradient') {
      const colors = args.map(hex).filter(Boolean);
      return { type: 'gradient', key: name, colors: colors.length >= 2 ? colors : ['#ffffff', '#000000'] };
    }
    if (name === 'rainbow') {
      const reverse = (args[0] || '').startsWith('!');
      const phase = Number.parseFloat((args[0] || '').replace('!', '')) || 0;
      return { type: 'rainbow', key: name, reverse, phase };
    }
    if (name === 'hover') {
      return { type: 'hover', key: name, title: args.length > 1 ? plain(args.slice(1).join(':')) : '' };
    }
    if (name === 'click') {
      return { type: 'click', key: name, title: args.length ? 'Kliknięcie: ' + args.join(': ') : '' };
    }
    if (name === 'insert') return { type: 'insert', key: name, title: args.length ? 'Wstawia: ' + args.join(':') : '' };
    if (name === 'key' || name === 'lang') {
      return closing ? null : { type: 'text', key: name, text: args[0] || '' };
    }
    if (name === 'font' || name === 'shadow' || name === 'transition') return { type: 'noop', key: name };
    return null;
  };

  // Tokenises the input into text and tag tokens; unrecognised tags become text.
  const tokenize = input => {
    const tokens = [];
    let text = '', tags = 0;
    for (let i = 0; i < input.length; i++) {
      const ch = input[i];
      if (ch === '\\' && (input[i + 1] === '<' || input[i + 1] === '\\')) { text += input[++i]; continue; }
      if (ch !== '<' || tags >= MAX_TAGS) { text += ch; continue; }
      let end = -1, quote = null;
      for (let j = i + 1; j < input.length && j < i + 512; j++) {
        const c = input[j];
        if (quote) { if (c === quote) quote = null; continue; }
        if (c === '"' || c === "'") { quote = c; continue; }
        if (c === '<' || c === '\n') break;
        if (c === '>') { end = j; break; }
      }
      if (end < 0) { text += ch; continue; }
      let body = input.slice(i + 1, end);
      const closing = body.startsWith('/');
      if (closing) body = body.slice(1);
      const selfClosing = body.endsWith('/');
      if (selfClosing) body = body.slice(0, -1);
      const tag = recognise(body, closing);
      if (!tag) { text += input.slice(i, end + 1); i = end; continue; }
      if (text) { tokens.push({ text }); text = ''; }
      tags++;
      tokens.push({ tag, closing, selfClosing });
      i = end;
    }
    if (text) tokens.push({ text });
    return { tokens, tags };
  };

  // Builds a tree: a closing tag closes the nearest open tag with the same key.
  const tree = tokens => {
    const rootNode = { children: [] };
    const stack = [rootNode];
    for (const token of tokens) {
      if (token.text !== undefined) { stack[stack.length - 1].children.push({ text: token.text }); continue; }
      const { tag } = token;
      if (token.closing) {
        for (let k = stack.length - 1; k > 0; k--) {
          if (stack[k].tag.key === tag.key || (tag.type === 'color' && stack[k].tag.type === 'color' && tag.key === 'color')) {
            stack.length = k;
            break;
          }
        }
        continue;
      }
      if (tag.type === 'reset') { stack.length = 1; continue; }
      if (tag.type === 'newline') { stack[stack.length - 1].children.push({ text: '\n' }); continue; }
      if (tag.type === 'text') { stack[stack.length - 1].children.push({ text: tag.text }); continue; }
      const node = { tag, children: [] };
      stack[stack.length - 1].children.push(node);
      if (!token.selfClosing) stack.push(node);
    }
    return rootNode;
  };

  const parse = input => {
    const source = String(input || '').slice(0, MAX_INPUT);
    const { tokens, tags } = tokenize(source);
    const segments = [];
    const walk = (node, style) => {
      if (node.text !== undefined) {
        const paint = style.paint;
        if (!paint) { segments.push({ ...style.base, text: node.text }); return; }
        for (const ch of Array.from(node.text)) {
          const color = /\s/.test(ch) ? style.base.color : paint.colorAt(paint.index);
          if (!/\s/.test(ch)) paint.index++;
          segments.push({ ...style.base, color, text: ch });
        }
        return;
      }
      const tag = node.tag;
      const base = { ...style.base };
      let paint = style.paint;
      if (tag) {
        if (tag.type === 'color') { base.color = tag.color; paint = null; }
        else if (tag.type === 'decoration') base[tag.decoration] = tag.value;
        else if (tag.type === 'hover' || tag.type === 'click' || tag.type === 'insert') {
          if (tag.title) base.title = [base.title, tag.title].filter(Boolean).join('\n');
          if (tag.type === 'click') base.clickable = true;
        } else if (tag.type === 'gradient' || tag.type === 'rainbow') {
          const total = Math.max(1, Array.from(collectText(node)).filter(ch => !/\s/.test(ch)).length);
          const stops = tag.colors;
          const colorAt = tag.type === 'gradient'
            ? i => {
              const t = total === 1 ? 0 : i / (total - 1);
              const scaled = t * (stops.length - 1);
              const at = Math.min(stops.length - 2, Math.floor(scaled));
              return mix(stops[at], stops[at + 1], scaled - at);
            }
            : i => {
              const position = (tag.reverse ? total - 1 - i : i) / total + tag.phase / 10;
              return hsl(position - Math.floor(position));
            };
          paint = { index: 0, colorAt };
        }
      }
      for (const child of node.children) walk(child, { base, paint });
    };
    const collectText = node => node.text !== undefined ? node.text : node.children.map(collectText).join('');
    walk(tree(tokens), { base: {}, paint: null });
    // Merge neighbouring segments with identical style so the DOM stays small.
    const merged = [];
    for (const segment of segments) {
      const last = merged[merged.length - 1];
      if (last && ['color', 'bold', 'italic', 'underlined', 'strikethrough', 'obfuscated', 'title', 'clickable']
        .every(key => last[key] === segment[key])) last.text += segment.text;
      else merged.push({ ...segment });
    }
    return { segments: merged, tags };
  };

  // Plain text of a MiniMessage string, used for hover tooltips.
  function plain(input) {
    return parse(input).segments.map(segment => segment.text).join('');
  }

  // True when the text contains at least one MiniMessage tag worth previewing.
  const detect = input => tokenize(String(input || '').slice(0, MAX_INPUT)).tags > 0;

  const api = { parse, plain, detect, COLORS };
  if (typeof module === 'object' && module.exports) module.exports = api;
  else root.miniportalMiniMessage = api;
})(typeof window !== 'undefined' ? window : globalThis);
