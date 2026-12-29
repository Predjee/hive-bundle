import assert from 'node:assert/strict';
import test from 'node:test';
import { cellsOf, choiceOf, dateOf, isYes, rowsOf } from '../../assets/controllers/list/rows.js';

const columns = [{ name: 'name', label: 'Naam' }, { name: 'born', label: 'Geboortedatum' }, { name: 'route', label: 'Afstand' }];

test('what is copied from a spreadsheet becomes rows', () => {
  assert.deepEqual(rowsOf('Jan de Vries\t2-5-2015\t5 km\r\nMía\t\t10 km\r\n\r\n', columns), [{ name: 'Jan de Vries', born: '2-5-2015', route: '5 km' }, { name: 'Mía', route: '10 km' }]);
});

test('names in the first line give the order, and a column nobody asks for is left out', () => {
  assert.deepEqual(rowsOf('afstand;Klas;NAAM\n5 km;6B;Jan\n', columns), [{ route: '5 km', name: 'Jan' }]);
});

test('quotes keep a comma, a new line and a quote together', () => {
  assert.deepEqual(cellsOf('\uFEFF"Vries, de",10\n"Jan ""J"" \nBos",5'), [['Vries, de', '10'], ['Jan "J" \nBos', '5']]);
  assert.deepEqual(rowsOf('', columns), []);
  assert.deepEqual(rowsOf('Jan\nMia', columns), [{ name: 'Jan' }, { name: 'Mia' }], 'Only names is enough.');
});

test('a choice is found by its name, by how it is stored and by how it starts', () => {
  const choices = [{ value: '10km', label: '10 km – € 9,00' }, { value: '5km', label: ' 5 km – € 7,50 ' }];
  assert.equal(choiceOf('5 KM', choices), '5km');
  assert.equal(choiceOf('10km', choices), '10km');
  assert.equal(choiceOf('15 km', choices), null);
});

test('a date is stored as a date field does, and yes is yes', () => {
  assert.deepEqual(['2-5-2015', '12/11/2014', '2015-05-02'].map(dateOf), ['2015-05-02', '2014-11-12', '2015-05-02']);
  assert.deepEqual(['x', 'Ja', 'nee', ''].map(isYes), [true, true, false, false]);
});
