import test from 'node:test';import assert from 'node:assert/strict';import {readJson} from '../public/assets/http.js';
test('Plain Not found produces useful error, never raw JSON SyntaxError',async()=>{await assert.rejects(readJson(new Response('Not found',{status:404})),/404/);});
test('HTML PHP errors do not leak raw response body into UI',async()=>{await assert.rejects(readJson(new Response('<html>secret</html>',{status:500})),e=>e.message.includes('HTTP 500')&&!e.message.includes('secret'));});
test('JSON errors and success handled correctly',async()=>{await assert.rejects(readJson(Response.json({error:'Không có quyền'},{status:403})),/Không có quyền/);assert.deepEqual(await readJson(Response.json({ok:true})),{ok:true});});
