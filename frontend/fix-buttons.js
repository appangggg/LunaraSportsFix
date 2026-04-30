const fs = require('fs');
const glob = require('glob');
const path = require('path');

const srcDir = 'c:/laragon/www/LunaraSportsFix/frontend/src/pages';
const files = glob.sync('**/*.tsx', { cwd: srcDir, absolute: true });
const components = glob.sync('**/*.tsx', { cwd: 'c:/laragon/www/LunaraSportsFix/frontend/src/components', absolute: true });

const allFiles = [...files, ...components];
let totalReplaced = 0;

allFiles.forEach(file => {
  let content = fs.readFileSync(file, 'utf8');
  let original = content;

  // Regex to find <button ... > tags that do NOT contain type=
  // We'll replace <button with <button type="button"
  // But wait, there are legitimate submit buttons. We only want to add it to buttons that are NOT explicitly type="submit" and are NOT used to submit.
  // Generally, if it has an onClick, it's usually safe to add type="button" unless it also submits.
  // Actually, any <button onClick={...}> inside a form will cause reload if no preventDefault is in onClick.
  // Let's just find all <button that don't have type= and replace with <button type="button"
  // Exception: <button className=... > if it says "Submit" or "Simpan" we shouldn't break it?
  // Actually, wait. Many forms rely on <button type="submit"> to submit. If they wrote <button>Simpan</button> inside a form, it currently defaults to submit. If we change it to type="button", it will stop submitting the form!
  
  // So we should ONLY add type="button" to buttons that have onClick handlers!
  content = content.replace(/<button(?![^>]*type=)([^>]*)onClick={/g, '<button type="button"$1onClick={');

  if (content !== original) {
    fs.writeFileSync(file, content);
    console.log('Fixed buttons in: ' + path.basename(file));
    totalReplaced++;
  }
});

console.log('Total files fixed: ' + totalReplaced);
