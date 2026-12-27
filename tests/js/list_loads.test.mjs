import test from 'node:test';
import assert from 'node:assert/strict';
import { loadFailure, watchLoad, watchingStrategy } from '../../packages/hive-core/assets/admin/shared/listLoads.js';

const settle = () => new Promise((resolve) => setTimeout(resolve, 0));

test('an ended login is told apart from a failed load and from an empty list', async () => {
  const session = [];
  const failed = [];
  const empty = [];
  watchLoad(Promise.reject({ status: 401 }), session).catch(() => {});
  watchLoad(Promise.reject({ status: 500 }), failed).catch(() => {});
  watchLoad(Promise.resolve({}), empty);
  await settle();

  assert.equal(loadFailure(session), 'session');
  assert.equal(loadFailure(failed), 'load');
  assert.equal(loadFailure(empty), null);
});

test('an aborted load is no failure, and a later load clears one', async () => {
  const rows = [];
  watchLoad(Promise.reject({ status: 500 }), rows).catch(() => {});
  await settle();
  watchLoad(Promise.reject({ name: 'AbortError' }), rows).catch(() => {});
  await settle();
  assert.equal(loadFailure(rows), null);
});

test('the watching strategy hands back the request Sulu can abort', async () => {
  const request = Promise.resolve({});
  request.abort = () => {};
  class Base {
    load() {
      return request;
    }
  }
  const Strategy = watchingStrategy(Base);
  const strategy = new Strategy();
  strategy.structureStrategy = { data: [] };

  assert.equal(strategy.load('products', {}), request);
  assert.ok(strategy instanceof Base);
});
