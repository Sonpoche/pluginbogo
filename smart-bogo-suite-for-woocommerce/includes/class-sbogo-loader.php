<?php
/**
 * Register all actions and filters for the plugin
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin loader class
 */
class SBOGO_Loader {

	/**
	 * Array of actions
	 */
	protected $actions;

	/**
	 * Array of filters
	 */
	protected $filters;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->actions = array();
		$this->filters = array();
	}

	/**
	 * Add a new action to the collection
	 *
	 * @param string $hook The name of the WordPress action
	 * @param object $component A reference to the instance of the object
	 * @param string $callback The name of the function definition
	 * @param int $priority The priority at which the function should be fired
	 * @param int $accepted_args The number of arguments that should be passed
	 */
	public function add_action( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
		$this->actions = $this->add( $this->actions, $hook, $component, $callback, $priority, $accepted_args );
	}

	/**
	 * Add a new filter to the collection
	 *
	 * @param string $hook The name of the WordPress filter
	 * @param object $component A reference to the instance of the object
	 * @param string $callback The name of the function definition
	 * @param int $priority The priority at which the function should be fired
	 * @param int $accepted_args The number of arguments that should be passed
	 */
	public function add_filter( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
		$this->filters = $this->add( $this->filters, $hook, $component, $callback, $priority, $accepted_args );
	}

	/**
	 * A utility function that is used to register the actions and hooks
	 *
	 * @param array $hooks The collection of hooks
	 * @param string $hook The name of the WordPress filter
	 * @param object $component A reference to the instance of the object
	 * @param string $callback The name of the function definition
	 * @param int $priority The priority at which the function should be fired
	 * @param int $accepted_args The number of arguments that should be passed
	 */
	private function add( $hooks, $hook, $component, $callback, $priority, $accepted_args ) {
		$hooks[] = array(
			'hook'          => $hook,
			'component'     => $component,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);

		return $hooks;
	}

	/**
	 * Register all of the hooks with WordPress
	 */
	public function run() {
		foreach ( $this->filters as $hook ) {
			add_filter(
				$hook['hook'],
				array( $hook['component'], $hook['callback'] ),
				$hook['priority'],
				$hook['accepted_args']
			);
		}

		foreach ( $this->actions as $hook ) {
			add_action(
				$hook['hook'],
				array( $hook['component'], $hook['callback'] ),
				$hook['priority'],
				$hook['accepted_args']
			);
		}
	}

	/**
	 * Remove a specific action
	 *
	 * @param string $hook The action hook
	 * @param object $component The component object
	 * @param string $callback The callback method
	 * @param int $priority The priority
	 */
	public function remove_action( $hook, $component, $callback, $priority = 10 ) {
		remove_action( $hook, array( $component, $callback ), $priority );
		
		// Remove from our internal array
		$this->actions = array_filter(
			$this->actions,
			function( $action ) use ( $hook, $component, $callback, $priority ) {
				return ! (
					$action['hook'] === $hook &&
					$action['component'] === $component &&
					$action['callback'] === $callback &&
					$action['priority'] === $priority
				);
			}
		);
	}

	/**
	 * Remove a specific filter
	 *
	 * @param string $hook The filter hook
	 * @param object $component The component object
	 * @param string $callback The callback method
	 * @param int $priority The priority
	 */
	public function remove_filter( $hook, $component, $callback, $priority = 10 ) {
		remove_filter( $hook, array( $component, $callback ), $priority );
		
		// Remove from our internal array
		$this->filters = array_filter(
			$this->filters,
			function( $filter ) use ( $hook, $component, $callback, $priority ) {
				return ! (
					$filter['hook'] === $hook &&
					$filter['component'] === $component &&
					$filter['callback'] === $callback &&
					$filter['priority'] === $priority
				);
			}
		);
	}

	/**
	 * Get all registered actions
	 */
	public function get_actions() {
		return $this->actions;
	}

	/**
	 * Get all registered filters
	 */
	public function get_filters() {
		return $this->filters;
	}

	/**
	 * Check if a hook is registered
	 *
	 * @param string $hook The hook name
	 * @param string $type 'action' or 'filter'
	 */
	public function has_hook( $hook, $type = 'action' ) {
		$hooks = 'action' === $type ? $this->actions : $this->filters;
		
		foreach ( $hooks as $registered_hook ) {
			if ( $registered_hook['hook'] === $hook ) {
				return true;
			}
		}
		
		return false;
	}

	/**
	 * Get hook count
	 */
	public function get_hook_count() {
		return array(
			'actions' => count( $this->actions ),
			'filters' => count( $this->filters ),
			'total'   => count( $this->actions ) + count( $this->filters ),
		);
	}

	/**
	 * Debug: List all registered hooks
	 */
	public function debug_hooks() {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'SBOGO Loader Debug:' );
			error_log( 'Actions: ' . wp_json_encode( $this->actions ) );
			error_log( 'Filters: ' . wp_json_encode( $this->filters ) );
		}
	}
}