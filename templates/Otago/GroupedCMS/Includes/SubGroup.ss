<li class="branded-menu__list-item branded-menu__subgroup $LinkingMode $FirstLast<% if $LinkingMode == 'current' %> opened<% end_if %>" id="Menu-{$Code}" title="{$Title.ATT}" data-group="{$Code.ATT}">
  <a href="{$Link}" aria-expanded="<% if $LinkingMode == 'current' %>true<% else %>false<% end_if %>" aria-controls="Menu-{$Code}-children">
    <span class="menu__icon menu__icon--chevron font-icon-right-open"></span>
    <% if $Icon %><span class="menu__icon {$Icon}"></span><% end_if %>
    <span class="text">{$Title}</span>
    <% if $Badge %><span class="branded-menu__badge<% if $BadgeTone %> branded-menu__badge--{$BadgeTone}<% end_if %>">{$Badge}</span><% end_if %>
  </a>
  <ul class="branded-menu branded-menu--child branded-menu--grandchild" id="Menu-{$Code}-children">
    <% loop $Children %>
      <li class="branded-menu__list-item $LinkingMode $FirstLast" id="Menu-{$Code}"<% if $AlsoActivePaths %> data-also-active="{$AlsoActivePaths.ATT}"<% end_if %>>
        <a href="{$Link}" $AttributesHTML>
          <% if $IconClass %>
            <span class="menu__icon {$IconClass}"></span>
          <% else_if $HasCSSIcon %>
            <span class="menu__icon icon icon-16 icon-{$Icon}">&nbsp;</span>
          <% else %>
            <span class="menu__icon font-icon-circle-star">&nbsp;</span>
          <% end_if %>
          <span class="text"><% if $SectionTitle %>$SectionTitle<% else %>$Title<% end_if %></span>
          <% if $Badge %><span class="branded-menu__badge<% if $BadgeTone %> branded-menu__badge--{$BadgeTone}<% end_if %>">{$Badge}</span><% end_if %>
        </a>
      </li>
    <% end_loop %>
  </ul>
</li>
