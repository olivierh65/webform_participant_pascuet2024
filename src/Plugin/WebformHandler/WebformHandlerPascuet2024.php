<?php

namespace Drupal\webform_participant_pascuet2024\Plugin\WebformHandler;

use Drupal\Component\Utility\Xss;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Markup;
use Drupal\webform\Plugin\WebformHandlerBase;
use Drupal\webform\WebformInterface;
use Drupal\webform\WebformSubmissionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

use Drupal\webform\Utility\WebformFormHelper;

/**
 * Webform civi handler.
 *
 * @WebformHandler(
 *   id = "participant_pascuet2024",
 *   label = @Translation("participant_pascuet2024"),
 *   category = @Translation("CiviCRM"),
 *   description = @Translation("Create participant for pascuet2024."),
 *   cardinality = \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_SINGLE,
 *   results = \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_IGNORED,
 *   submission = \Drupal\webform\Plugin\WebformHandlerInterface::SUBMISSION_REQUIRED,
 * )
 */
class WebformHandlerPascuet2024 extends WebformHandlerBase {

  /**
   * The webform token manager.
   *
   * @var \Drupal\webform\WebformTokenManagerInterface
   */
  protected $tokenManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->tokenManager = $container->get('webform.token_manager');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function postSave(WebformSubmissionInterface $webform_submission, $update = TRUE) {
    $state = $webform_submission->getWebform()->getSetting('results_disabled') ? WebformSubmissionInterface::STATE_COMPLETED : $webform_submission->getState();
    // Perform bootstrap
    \Drupal::service('civicrm')->initialize();
    ////////////
    $event_id = 218;
    $destinataire = 'olivier@mcm65.famh.fr';
    ////////////
    $datas = $webform_submission->getData();

    if (!empty($datas['civicrm_id'])) {
      // verifie si les informations de contact sont coherentes
      $contacts = \Civi\Api4\Contact::get(false)
        ->addSelect('id', 'first_name', 'last_name', 'email_primary.email', 'phone_primary.phone')
        ->addWhere('id', '=', $datas['civicrm_id'])
        ->setLimit(25)
        ->execute();
      if ($contacts->count() != 1) {
        if ($contacts->count() == 0) {
          \Drupal::logger('webform_participant_pascuet2024')->error('civicrm_id inconnu :' . $datas['civicrm_id'] .
            ' Nom saisi :' . $datas['nom']);
          $this->sendMail(
            $destinataire,
            '[handler] civicrm_id inconnu ' . $datas['nom'],
            'nom saisi : ' . $datas['nom'] . '<br>' .
              'prenom saisi : ' . $datas['prenom'] . '<br>' .
              'email saisi: ' . $datas['email'] . '<br>' .
              'telephone saisi: ' . $datas['portable']
          );
        }
        return;
      }
      if (
        (trim(strtolower($datas['nom']))) != (trim(strtolower($contacts->first()['last_name']))) ||
        (trim(strtolower($datas['prenom']))) != (trim(strtolower($contacts->first()['first_name']))) ||
        (trim(strtolower($datas['email']))) != (trim(strtolower($contacts->first()['email_primary.email'])))
      ) {
        \Drupal::logger('webform_participant_pascuet2024')->error('Incoherence user :' . $datas['civicrm_id'] .
          ' Nom saisi :' . $datas['nom']);
        $this->sendMail(
          $destinataire,
          '[handler] Incoherence user ' . $datas['nom'],
          'nom saisi : ' . $datas['nom'] . ' Civicrm=> ' . $contacts->first()['last_name'] . '<br>' .
            'prenom saisi : ' . $datas['prenom'] . ' Civicrm=> ' . $contacts->first()['first_name'] . '<br>' .
            'email saisi: ' . $datas['email'] . ' Civicrm=> ' . $contacts->first()['email_primary.email'] . '<br>' .
            'telephone saisi: ' . $datas['portable'] . ' Civicrm=> ' . $contacts->first()['phone_primary.phone']
        );
        return;
      }
    } else {
      // Pas d'id, recherche par email
      $contacts = \Civi\Api4\Contact::get(false)
        ->addSelect('id', 'first_name', 'last_name', 'email_primary.email', 'phone_primary.phone')
        ->addWhere('email_primary.email', '=', trim($datas['email']))
        ->addWhere('last_name', '=', trim($datas['nom']))
        ->setLimit(25)
        ->execute();
      if ($contacts->count() != 1) {
        \Drupal::logger('webform_participant_pascuet2024')->error('User inconnu : Nom saisi :' . $datas['nom']);
        $this->sendMail(
          $destinataire,
          '[handler] User inconnu ' . $datas['nom'],
          'nom saisi : ' . $datas['nom'] . ' Civicrm=> ' . $contacts->first()['last_name'] . '<br>' .
            'prenom saisi : ' . $datas['prenom'] . ' Civicrm=> ' . $contacts->first()['first_name'] . '<br>' .
            'email saisi: ' . $datas['email'] . ' Civicrm=> ' . $contacts->first()['email_primary.email'] . '<br>' .
            'telephone saisi: ' . $datas['portable'] . ' Civicrm=> ' . $contacts->first()['phone_primary.phone']
        );
        return;
      } else {
        if (
          (trim(strtolower($datas['nom']))) != (trim(strtolower($contacts->first()['last_name']))) ||
          (trim(strtolower($datas['prenom']))) != (trim(strtolower($contacts->first()['first_name']))) ||
          (trim(strtolower($datas['email']))) != (trim(strtolower($contacts->first()['email_primary.email'])))
        ) {
          \Drupal::logger('webform_participant_pascuet2024')->error('Incoherence user :' . $datas['civicrm_id'] .
            ' Nom saisi :' . $datas['nom']);
          $this->sendMail(
            $destinataire,
            '[handler] Incoherence user ' . $datas['nom'],
            'nom saisi : ' . $datas['nom'] . ' Civicrm=> ' . $contacts->first()['last_name'] . '<br>' .
              'prenom saisi : ' . $datas['prenom'] . ' Civicrm=> ' . $contacts->first()['first_name'] . '<br>' .
              'email saisi: ' . $datas['email'] . ' Civicrm=> ' . $contacts->first()['email_primary.email'] . '<br>' .
              'telephone saisi: ' . $datas['portable'] . ' Civicrm=> ' . $contacts->first()['phone_primary.phone']
          );
          return;
        }
      }
      $datas['civicrm_id'] = $contacts->first()['id'];
    }

    // recupere les status
    $participantStatusTypes = \Civi\Api4\ParticipantStatusType::get(false)
      ->addSelect('id', 'name', 'label', 'class:label', 'class', 'class:name')
      ->addClause('OR', ['label', '=', 'Attente de validation'], ['label', '=', "A repondu, mais n'est pas disponible"])
      ->setLimit(25)
      ->execute();
    $status = [];
    foreach ($participantStatusTypes as $participantStatusType) {
      if ($participantStatusType['class'] == 'Negative') {
        $status['non'] = $participantStatusType['id'];
        continue;
      }
      if ($participantStatusType['class'] == 'Waiting') {
        $status['oui'] = $participantStatusType['id'];
        continue;
      }
    }

    $participants = \Civi\Api4\Participant::get(false)
      ->addWhere('event_id', '=', $event_id)
      ->addWhere('contact_id', '=', $datas['civicrm_id'])
      ->setLimit(25)
      ->execute();

    
    if ($participants->count() == 0) {
      $results = \Civi\Api4\Participant::create(FALSE)
        ->addValue('contact_id', $datas['civicrm_id'])
        ->addValue('event_id', $event_id)
        ->addValue('status_id', strtolower($datas['participe_a_la_sortie']) == 'oui' ? $status['oui'] : $status['non'])
        ->addValue('role_id', [
          1,
        ])
        ->addValue('sortie_Pascuet_Offroad_Center.Arrive_vendredi', strtolower($datas['repas_vendredi']) == 'oui' ? 1 : 0)
        ->addValue('sortie_Pascuet_Offroad_Center.Depart_Lundi', strtolower($datas['petit_dej_lundi']) == 'oui' ? 1 : 0)
        ->addValue('sortie_Pascuet_Offroad_Center.Observations', $datas['observations'])
        ->addValue('sortie_Pascuet_Offroad_Center.Roule_lundi', strtolower($datas['roulage_lundi']) == 'oui' ? 1 : 0)
        ->addValue('sortie_Pascuet_Offroad_Center.groupe', $datas['groupe'])
        ->execute();
    } else {
      $results = \Civi\Api4\Participant::update(false)
        ->addValue('status_id', strtolower($datas['participe_a_la_sortie']) == 'oui' ? $status['oui'] : $status['non'])
        ->addValue('role_id', [
          1,
        ])
        ->addValue('sortie_Pascuet_Offroad_Center.Arrive_vendredi', strtolower($datas['repas_vendredi']) == 'oui' ? 1 : 0)
        ->addValue('sortie_Pascuet_Offroad_Center.Depart_Lundi', strtolower($datas['petit_dej_lundi']) == 'oui' ? 1 : 0)
        ->addValue('sortie_Pascuet_Offroad_Center.Observations', $datas['observations'])
        ->addValue('sortie_Pascuet_Offroad_Center.Roule_lundi', strtolower($datas['roulage_lundi']) == 'oui' ? 1 : 0)
        ->addValue('sortie_Pascuet_Offroad_Center.groupe', $datas['groupe'])
        ->addWhere('contact_id', '=', $datas['civicrm_id'])
        ->addWhere('event_id', '=', $event_id)
        /* ->addWhere('id', '=', $participants->first()['id']) */
        ->execute();
    }
  }

  private function sendMail($to, $subject, $message) {

    $module = 'webform_participant_pascuet2024';
    $key = 'user_coherence';
    $reply = NULL;
    $send = TRUE;
    $host = \Drupal::request()->getHost();

    $params['subject'] = $subject;
    $params['message'] = $message;

    $mailManager = \Drupal::service('plugin.manager.mail');
    $mailManager->mail($module, $key, $to, null, $params, $reply, $send);
  }
}
