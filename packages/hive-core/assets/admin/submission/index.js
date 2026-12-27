import { viewRegistry } from 'sulu-admin-bundle/containers';
import InboxView from './inbox/InboxView';
import AnswerResults from './results/AnswerResults';

export function registerSubmission() {
  viewRegistry.add('yiggle_hive.inbox', InboxView);
  viewRegistry.add('yiggle_hive.answer_results', AnswerResults);
}
