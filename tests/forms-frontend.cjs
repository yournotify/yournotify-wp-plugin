// Run with NODE_PATH pointing to installed jsdom/jquery test dependencies.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const {JSDOM} = require('jsdom');
const dom = new JSDOM(fs.readFileSync(process.argv[2], 'utf8'), {url:'http://127.0.0.1:8080', runScripts:'outside-only'});
const $ = require('jquery')(dom.window);
dom.window.jQuery = $;
dom.window.YournotifyVars = {ajax_url:'/wp-admin/admin-ajax.php', nonce:'global-legacy-nonce', i18n:{loading:'Submitting',generic_error:'Error'}};
const pending = [];
$.ajax = options => {
 options.data = Object.fromEntries(new URLSearchParams(options.data));
 const p = {options, done(fn){this.success=fn;return this;},fail(fn){this.failure=fn;return this;},always(fn){this.finish=fn;return this;}};
 pending.push(p); return p;
};
dom.window.eval(fs.readFileSync(process.argv[3], 'utf8'));
const forms = $('form.yournotify-subscribe-form');
assert.equal(forms.length,2);
forms.each(function(i){$(this).find('[name=name]').val('QA '+i);$(this).find('[name=email]').val('qa'+i+'@example.test');$(this).find('[name=message]').val('Custom message '+i);});
forms.eq(0).trigger('submit');forms.eq(1).trigger('submit');
assert.equal(pending.length,2);
for (let i=0;i<2;i++){
 assert.equal(pending[i].options.data.form_id,forms.eq(i).find('[name=form_id]').val());
 assert.equal(pending[i].options.data._wpnonce,forms.eq(i).find('[name=_wpnonce]').val());
 assert.equal(pending[i].options.data.email,'qa'+i+'@example.test');
 assert.equal(pending[i].options.data.message,'Custom message '+i);
 assert.equal(pending[i].options.data.api_key,undefined);assert.equal(pending[i].options.data.list_id,undefined);
}
assert.notEqual(pending[0].options.data.form_id,pending[1].options.data.form_id);
forms.eq(0).trigger('submit');assert.equal(pending.length,2,'Duplicate submission prevented');
pending[0].success({success:true,data:{message:'Welcome A'}});pending[0].finish();
assert.equal(forms.eq(0).find('.js-yournotify-frontend-notice').text(),'Welcome A');
assert.equal(forms.eq(0).find('[name=email]').val(),'');
assert.equal(forms.eq(1).find('[name=email]').val(),'qa1@example.test');
pending[1].failure({responseJSON:{data:{message:'Please try again'}}});pending[1].finish();
assert.equal(forms.eq(1).find('.js-yournotify-frontend-notice').text(),'Please try again');
assert.equal(forms.eq(1).find('[name=email]').val(),'qa1@example.test');
assert.equal(forms.eq(1).find('button').prop('disabled'),false);
console.log('Passed: two independent forms, per-form ID/nonce, no client credentials/list overrides, duplicate guard, scoped success/reset and failure/retry.');
dom.window.close();
