import React from 'react';
import { ChoiceCards } from './ui';

// Sulu's schema holds observable lists, which are no arrays to JavaScript.
const listOf = (option) => Array.from(option?.value ?? []);

/** A choice of a few in Sulu's own forms: a card each, with a sentence that says what it means. Sulu shows the label above it. */
export default function ChoiceCardsField({ dataPath, label, value, disabled, onChange, onFinish, schemaOptions = {} }) {
  const cards = new Map(listOf(schemaOptions.cards).map((card) => [String(card.name), card]));

  return React.createElement(ChoiceCards, {
    name: `hive-cards${dataPath}`,
    legend: label,
    hideLegend: true,
    value,
    disabled: Boolean(disabled),
    choices: listOf(schemaOptions.values).map((choice) => ({
      value: choice.name,
      label: choice.title,
      help: cards.get(String(choice.name))?.title,
      icon: cards.get(String(choice.name))?.value,
    })),
    onChange: (chosen) => {
      onChange(chosen);
      onFinish();
    },
  });
}
