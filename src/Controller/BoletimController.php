<?php

namespace Drupal\boletim\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

class BoletimController extends ControllerBase {

  public function index() {

    $form = $this->formBuilder()->getForm('Drupal\boletim\Form\BoletimForm');

    return [
      '#theme'   => 'boletim',
      '#form' => $form,
      '#cache' => [
        'max-age' => 8600,
      ],
      '#attached' => [
        'library' => [
          'boletim/boletim',
        ],
      ],
    ];

  }

  public function send(NodeInterface $node, string $email) {

    $tos = explode(",", $email);
    $mailManager = \Drupal::service('plugin.manager.mail');
    $module = 'boletim';
    $key = 'boletim_key';
    $params['from_name'] = 'Boletim FFLCH';
    $params['from_mail'] = 'boletimfflch@usp.br';
    $params['subject'] = $node->getTitle();
    $params['message'] = $node->body->value;
    $langcode = $this->currentUser()->getPreferredLangcode();
    $reply = NULL;
    $send = TRUE;

    foreach ($tos as $to) {
      $to = trim($to);
      if ($to === '') {
        continue;
      }
      $result = $mailManager->mail($module, $key, $to, $langcode, $params, $reply, $send);

      if (empty($result['result'])) {
        $message = $this->t('There was a problem sending your email notification to @email.', ['@email' => $to]);
        $this->messenger()->addError($message);
        $this->getLogger('boletim')->error($message);
      }
      else {
        $message = $this->t('An email notification has been sent to @email ', ['@email' => $to]);
        $this->messenger()->addStatus($message);
        $this->getLogger('boletim')->notice($message);
      }
    }

    $url = Url::fromRoute('entity.node.edit_form', ['node' => $node->id()])->toString();
    return new RedirectResponse($url);
  }

}