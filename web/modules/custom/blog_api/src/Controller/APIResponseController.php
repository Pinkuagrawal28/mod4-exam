<?php

namespace Drupal\blog_api\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Drupal\user\Entity\User;

/**
 * Returns API By Filters
 */
class APIResponseController extends ControllerBase {

  /**
   * This is entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * This is a constructor.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   This will be used to fetch the nodes.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   * Fetching all blogs nodes data.
   *
   * @param Request $request
   *  To get the current request.
   *
   * @return JsonResponse
   *  If the header is correct it will return a json response.
   */
  public function fetchByAll(Request $request) {
    $headers = $request->headers->get('api-key');
    if ($headers === '123x4') {
      $nodes = $this->entityTypeManager->getStorage('node')->getQuery()
        ->condition('type', 'blog_type')
        ->accessCheck(FALSE)
        ->execute();
      $results = $this->entityTypeManager->getStorage('node')->loadMultiple($nodes);

      $json_array = [
        'status' => 'success',
        'message' => 'Fetched all the Blogs',
        'title' => 'blogs',
        'data' => [],
      ];
      foreach($results as $result) {
        $tags = [];
        foreach ($result->get('field_ntags') as $tag) {
          $tags[] = $tag->entity->getName();
        }
        $json_array['data'][] = [
          'id' => $result->id(),
          'title' => $result->get('title')->value,
          'author' => $result->getOwner()->getDisplayName(),
          'body' => $result->get('field_body')->value,
          'publish_date' => $result->get('field_published_date')->value,
          'tags' => $tags,
        ];
      }
      return new JsonResponse($json_array);
    }
    else {
      throw new AccessDeniedHttpException();
    }
  }

  /**
   * Fetching all blogs nodes data based on time range.
   *
   * @param string $date_form
   *  Starting date to search.
   * @param string $date_to
   *  End date to search.
   * @param Request $request
   *  To get the current request.
   *
   * @return JsonResponse
   *  If the header is correct it will return a json response.
   */
  public function filterByDate($date_form, $date_to, Request $request) {
    $headers = $request->headers->get('api-key');
    if ($headers === '123x4') {
      $nodes = $this->entityTypeManager->getStorage('node')->getQuery()
        ->condition('type', 'blog_type')
        ->condition('field_published_date', $date_form, '>=')
        ->condition('field_published_date', $date_to, '<=')
        ->accessCheck(FALSE)
        ->execute();
      $results = $this->entityTypeManager->getStorage('node')->loadMultiple($nodes);
      $json_array = [
        'status' => 'success',
        'message' => 'blogs found By Date Range',
        'type' => 'blogs',
        'date-form' => $date_form,
        'date-to' => $date_to,
        'data' => [],
      ];
      foreach($results as $result) {
        $tags = [];
        foreach ($result->get('field_ntags') as $tag) {
          $tags[] = $tag->entity->getName();
        }
        $json_array['data'][] = [
          'id' => $result->id(),
          'title' => $result->get('title')->value,
          'author' => $result->getOwner()->getDisplayName(),
          'body' => $result->get('field_body')->value,
          'publish_date' => $result->get('field_published_date')->value,
          'tags' => $tags,
        ];
      }
      return new JsonResponse($json_array);
    }
    else {
      throw new AccessDeniedHttpException();
    }
  }

  /**
   * Fetching all blogs nodes based on tags.
   *
   * @param string $tag
   *  Search tag.
   * @param Request $request
   *  To get the current request.
   *
   * @return JsonResponse
   *   If the header is correct it will return a json response.
   */
  public function filterByTags($tag, Request $request) {
    $headers = $request->headers->get('api-key');
    if ($headers === '123x4') {

      $tids = $this->entityTypeManager->getStorage('taxonomy_term')->getQuery()
        ->condition('name', $tag)
        ->accessCheck(FALSE)
        ->execute();

      if (empty($tids)) {
        return new JsonResponse([
          'status' => 'success',
          'message' => 'No blogs found',
          'type' => 'blogs',
          'tag' => $tag,
          'data' => [],
        ]);
      }

      $nodes = $this->entityTypeManager->getStorage('node')->getQuery()
        ->condition('type', 'blog_type')
        ->condition('field_ntags', reset($tids), '=')
        ->accessCheck(FALSE)
        ->execute();
      $results = $this->entityTypeManager()->getStorage('node')->loadMultiple($nodes);
      $json_array = [
        'status' => 'success',
        'message' => 'Succefuy fetched The Blogs by tags',
        'type' => 'blogs',
        'tag' => $tag,
        'data' => [],
      ];

      foreach ($results as $result) {
        $tags = [];
        foreach ($result->get('field_ntags') as $tag_item) {
          $tags[] = $tag_item->entity->getName();
        }
        $json_array['data'][] = [
          'id' => $result->id(),
          'title' => $result->get('title')->value,
          'author' => $result->getOwner()->getDisplayName(),
          'body' => $result->get('field_body')->value,
          'publish_date' => $result->get('field_published_date')->value,
          'tags' => $tags,
        ];
      }
      return new JsonResponse($json_array);
    }
    else {
      throw new AccessDeniedHttpException();
    }
  }

    /**
   * Fetching all blogs nodes based on author.
   *
   * @param string $author_name
   *  Search author name.
   * @param Request $request
   *  To get the current request.
   * @return JsonResponse
   *   If the header is correct it will return a json response.
   */
  public function filterByAuthor($author_name, Request $request) {
    $headers = $request->headers->get('api-key');
    if ($headers === '123x4') {
      $uids = $this->entityTypeManager->getStorage('user')->getQuery()
        ->condition('name', $author_name)
        ->accessCheck(FALSE)
        ->execute();

      if (empty($uids)) {
        return new JsonResponse([
          'status' => 'success',
          'message' => 'Succefuy fetched The Blogs By author',
          'type' => 'blogs',
          'author' => $author_name,
          'data' => [],
        ]);
      }

      $nodes = $this->entityTypeManager->getStorage('node')->getQuery()
        ->condition('type', 'blog_type')
        ->condition('uid', reset($uids), '=')
        ->accessCheck(FALSE)
        ->execute();
      $results = $this->entityTypeManager()->getStorage('node')->loadMultiple($nodes);
      $json_array = [
        'type' => 'blogs',
        'author' => $author_name,
        'data' => [],
      ];
      foreach ($results as $result) {
        $tags = [];
        foreach ($result->get('field_ntags') as $tag_item) {
          $tags[] = $tag_item->entity->getName();
        }
        $json_array['data'][] = [
          'id' => $result->id(),
          'title' => $result->get('title')->value,
          'author' => $result->getOwner()->getDisplayName(),
          'body' => $result->get('field_body')->value,
          'publish_date' => $result->get('field_published_date')->value,
          'tags' => $tags,
        ];
      }
      return new JsonResponse($json_array);
    }
    else {
      throw new AccessDeniedHttpException();
    }
  }

}