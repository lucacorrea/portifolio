'use strict';
// Máscara apenas visual. O servidor continua responsável pela validação do CPF.
(() => {
  const digits = value => String(value ?? '').replace(/\D/g, '');
  const isCpfText = value => /^[\d.\-\s]+$/.test(value);
  const format = value => digits(value).slice(0, 11)
    .replace(/^(\d{3})(\d)/, '$1.$2')
    .replace(/^(\d{3}\.\d{3})(\d)/, '$1.$2')
    .replace(/^(\d{3}\.\d{3}\.\d{3})(\d)/, '$1-$2');
  const states = new WeakMap();
  const masked = input => input instanceof HTMLInputElement && input.matches('[data-cpf-mask]');
  const mixed = input => input.dataset.cpfMask === 'login';
  function caretForDigits(value, count) {
    if (!count) return 0;
    for (let i = 0, seen = 0; i < value.length; i++) {
      if (/\d/.test(value[i]) && ++seen === count) return i + 1;
    }
    return value.length;
  }
  function update(input) {
    const value = input.value;
    const pos = input.selectionStart ?? value.length;
    const prev = states.get(input);
    let raw = value, rawPos = pos;
    // Remove somente os separadores automáticos que sobreviveram à edição.
    // Assim um e-mail começando por números não herda os pontos do CPF.
    if (mixed(input) && prev && prev.value !== value) {
      let start = 0, end = 0;
      while (start < prev.value.length && start < value.length && prev.value[start] === value[start]) start++;
      while (end < prev.value.length-start && end < value.length-start && prev.value[prev.value.length-1-end] === value[value.length-1-end]) end++;
      const remove = new Set();
      for (const i of prev.auto) {
        if (i < start) remove.add(i);
        else if (i >= prev.value.length-end) remove.add(i + value.length-prev.value.length);
      }
      raw = [...value].filter((_, i) => !remove.has(i)).join('');
      rawPos = pos - [...remove].filter(i => i < pos).length;
    }
    if (mixed(input) && (!isCpfText(raw) || digits(raw).length > 11)) {
      if (raw !== value) { input.value = raw; input.setSelectionRange(rawPos, rawPos); }
      states.set(input, {value: raw, auto: []});
      return;
    }
    // Não destrua pontuação digitada de propósito em e-mails com prefixo numérico.
    // Ex.: 12.34@exemplo.com ou 123.456@exemplo.com.
    let next = format(raw);
    if (mixed(input)) {
      let seen = 0, compatible = true;
      for (const c of raw) {
        if (/\d/.test(c)) seen++;
        else if ((c === '.' && (seen === 3 || seen === 6)) || (c === '-' && seen === 9)) {}
        else { compatible = false; break; }
      }
      if (!compatible || /[.\-]{2}/.test(raw)) {
        if (raw !== value) { input.value = raw; input.setSelectionRange(rawPos, rawPos); }
        states.set(input, {value: raw, auto: []});
        return;
      }
      if (/[.\-]$/.test(raw)) next += raw.at(-1);
    }
    const explicit = new Set();
    let count = 0;
    for (const c of raw) {
      if (/\d/.test(c)) count++;
      else if (c === '.' || c === '-') explicit.add(`${count}:${c}`);
    }
    const auto = [];
    count = 0;
    for (let i = 0; i < next.length; i++) {
      if (/\d/.test(next[i])) count++;
      else if (!explicit.has(`${count}:${next[i]}`)) auto.push(i);
    }
    if (next !== value) {
      input.value = next;
      const caret = caretForDigits(next, digits(raw.slice(0, rawPos)).length);
      input.setSelectionRange(caret, caret);
    }
    states.set(input, {value: next, auto});
  }
  document.addEventListener('input', event => {
    if (masked(event.target) && !event.isComposing) update(event.target);
  });
  document.addEventListener('compositionend', event => {
    if (masked(event.target)) update(event.target);
  });
  // Apagar um separador com Backspace/Delete deve apagar o dígito adjacente,
  // em vez de reinserir o ponto/traço e deixar o cursor preso.
  document.addEventListener('beforeinput', event => {
    const input = event.target;
    if (!masked(input) || (mixed(input) && !isCpfText(input.value))) return;
    const p = input.selectionStart;
    if (p === null || p !== input.selectionEnd) return;
    const back = event.inputType === 'deleteContentBackward';
    const forward = event.inputType === 'deleteContentForward';
    const isSep = c => c === '.' || c === '-';
    if (back && isSep(input.value[p-1]) && p >= 2) input.setSelectionRange(p-2,p);
    else if (forward && isSep(input.value[p]) && p+1 < input.value.length) input.setSelectionRange(p,p+2);
  });
  // Também atua nos formulários criados dinamicamente e em new FormData(form).
  document.addEventListener('formdata', event => {
    for (const input of event.target.querySelectorAll('[data-cpf-mask]')) {
      if (!input.name || input.disabled || !event.formData.has(input.name)) continue;
      if (!mixed(input) || isCpfText(input.value.trim())) event.formData.set(input.name, digits(input.value));
    }
  });
})();
