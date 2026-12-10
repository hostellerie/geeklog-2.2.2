const assert = require('assert');
const fs = require('fs');
const vm = require('vm');
const path = require('path');
const root = path.join(__dirname, '..', 'public_html');
let config;
const element = {offsetHeight:300};
const ctx = vm.createContext({
    URL, geeklog: {site_url:'https://example.test/site'},
    geeklogAllowedHtml: {img:{src:1}}, geeklogFileManager:false,
    geeklogTinyMceBase:'/tinymce', geeklogTinyMceLanguage:'en',
    geeklogTinyMceCacheSuffix:'', document:{getElementById:()=>element},
    window:{setTimeout, clearTimeout, console}, console,
    tinymce:{init:options=>{config=options; options.setup({on:(name, cb)=>{if(name==='init') cb();}}); return Promise.resolve([]);}}
});
function load(file) { vm.runInContext(fs.readFileSync(path.join(root,file),'utf8'),ctx); }
load('javascript/advanced_editor.js');
load('editors/tinymce/functions.js');
const normalize = ctx.AdvancedEditor.secureLocalImageUrl;
const cases = [
    ['http://example.test/a.png?x=1#b','https://example.test/a.png?x=1#b'],
    ['HTTP://EXAMPLE.TEST:80/a.png','https://example.test/a.png'],
    ['http://external.test/a.png','http://external.test/a.png'],
    ['http://example.test.evil.test/a.png','http://example.test.evil.test/a.png'],
    ['http://example.test:8080/a.png','http://example.test:8080/a.png'],
    ['http://user@example.test/a.png','http://user@example.test/a.png'],
    ['https://example.test/a.png','https://example.test/a.png'],
    ['/a.png','/a.png'], ['//example.test/a.png','//example.test/a.png'],
    ['data:image/png;base64,AA','data:image/png;base64,AA'],
    ['http://','http://']
];
for (const [input, expected] of cases) assert.strictEqual(normalize(input),expected);
ctx.geeklog.site_url='http://example.test';
assert.strictEqual(normalize(cases[0][0]),cases[0][0]);
ctx.geeklog.site_url='https://example.test:8443';
assert.strictEqual(normalize(cases[0][0]),cases[0][0]);
ctx.geeklog.site_url='https://example.test/site';
ctx.AdvancedEditor.api.tinymce.newEditor('editor',{toolbar:1});
setImmediate(()=>{
    assert(config);
    for(const [input,expected] of cases) {
        assert.strictEqual(config.urlconverter_callback(input,'img',true,'src'),expected);
        assert.strictEqual(config.urlconverter_callback(input,{nodeName:'IMG'},true,'src'),expected);
        assert.strictEqual(config.urlconverter_callback(input,'a',true,'href'),input);
        assert.strictEqual(config.urlconverter_callback(input,'iframe',true,'src'),input);
        assert.strictEqual(config.urlconverter_callback(input,null,true,'src'),input);
    }
    console.log('Local HTTPS image URL regression passed');
});
